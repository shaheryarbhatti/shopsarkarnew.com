<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        $p = new Product();
        $p->forceFill([
            'name'              => 'Test Perfume',
            'slug'              => 'test-perfume-' . uniqid(),
            'price'             => 1000,
            'contributor_price' => 0,
            'stock'             => 50,
            'manage_stock'      => false,
            'status'            => 'active',
        ])->save();

        return $p;
    }

    private function base(): array
    {
        return [
            'customer_name'  => 'Guest Buyer',
            'phone'          => '03001234567',
            'country'        => 'Pakistan',
            'city'           => 'Lahore',
            'address'        => 'House 1, Street 2',
            'payment_method' => 'cod',
        ];
    }

    /** COD: order places with NO email, as a guest, with no account created. */
    public function test_guest_can_checkout_without_email(): void
    {
        $product = $this->makeProduct();

        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1]);

        $res = $this->post('/checkout', $this->base()); // no 'email' key at all

        $order = Order::latest('id')->first();

        $this->assertNotNull($order, 'Order should be created');
        $res->assertRedirect(route('order.success', $order->order_number));
        $this->assertNull($order->user_id, 'Guest order must have no user_id');
        $this->assertNull($order->email, 'Order email should be null');
        $this->assertSame(0, User::count(), 'No account should be created for a guest');
    }

    /** A malformed email must NOT block the order — it is dropped silently. */
    public function test_invalid_email_does_not_block_order(): void
    {
        $product = $this->makeProduct();
        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1]);

        $res = $this->post('/checkout', $this->base() + ['email' => 'not-an-email']);

        $order = Order::latest('id')->first();
        $this->assertNotNull($order, 'Order should still be created despite bad email');
        $res->assertRedirect(route('order.success', $order->order_number));
        $this->assertNull($order->email, 'Invalid email should be dropped to null');
        $this->assertSame(0, User::count(), 'No account for a dropped email');
    }

    /** With a valid email, an account IS created (old behaviour preserved). */
    public function test_valid_email_still_creates_account(): void
    {
        // Production seeds this role; the in-memory test DB needs it so the
        // account-creation path (resolveUser → assignRole) can run.
        \Spatie\Permission\Models\Role::findOrCreate('customer', 'web');

        $product = $this->makeProduct();
        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1]);

        $res = $this->post('/checkout', $this->base() + ['email' => 'buyer@example.com']);

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('buyer@example.com', $order->email);
        $this->assertNotNull($order->user_id, 'A valid email should create / attach an account');
        $this->assertSame(1, User::where('email', 'buyer@example.com')->count());
    }
}
