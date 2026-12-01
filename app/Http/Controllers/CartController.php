<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\PricingService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $qty = (int) ($data['quantity'] ?? 1);

        if ($product->manage_stock && $product->stock <= 0) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'This product is out of stock.'], 422);
            }

            return back()->with('error', 'This product is out of stock.');
        }

        cart()->add($product->id, $qty);

        // Track the add-to-cart (IP + who + when). Deferred write → no delay.
        ActivityLogger::record('add_to_cart', $request, [
            'product_id' => $product->id,
            'product'    => $product->name,
            'qty'        => $qty,
            'buy_now'    => $request->input('action') === 'buy',
        ]);

        // "Shop Now" adds the item and goes straight to checkout (never AJAX).
        if ($request->input('action') === 'buy') {
            return redirect()->route('checkout');
        }

        // Add to Cart via AJAX: no reload, just the new cart count for the badge + animation.
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'count' => cart()->count(),
                'name' => $product->name,
                'image' => $product->thumbnail_url,
                'qty' => $qty,
                'total' => money($product->final_price * $qty),
            ]);
        }

        return back()->with('cart_added', [
            'name' => $product->name,
            'image' => $product->thumbnail_url,
            'qty' => $qty,
            'price' => $product->final_price,
        ]);
    }

    public function update(Request $request, PricingService $pricing)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        cart()->update($data['product_id'], $data['quantity']);

        // AJAX (quantity +/- on checkout): return fresh totals, no page reload.
        if ($request->wantsJson()) {
            $items  = cart()->items();
            $line   = $items->first(fn ($l) => $l->product->id == $data['product_id']);
            $totals = $pricing->totals(cart()->subtotal());

            return response()->json([
                'product_id'    => (int) $data['product_id'],
                'qty'           => $line?->qty ?? 0,
                'line_subtotal' => money($line?->subtotal ?? 0),
                'subtotal'      => money($totals['subtotal']),
                'shipping_free' => $totals['free_shipping'] || $totals['shipping'] <= 0,
                'shipping'      => money($totals['shipping']),
                'tax'           => money($totals['tax']),
                'tax_enabled'   => $totals['tax_enabled'],
                'total'         => money($totals['total']),
                'count'         => cart()->count(),
                'empty'         => cart()->isEmpty(),
            ]);
        }

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        cart()->remove($data['product_id']);

        return back()->with('success', 'Item removed from cart.');
    }
}
