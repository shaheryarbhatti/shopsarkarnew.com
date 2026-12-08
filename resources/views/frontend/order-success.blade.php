<x-storefront title="Order Placed" footer="full" :noindex="true">

    <section class="container-x py-16">
        <div class="mx-auto max-w-2xl">
            <div class="card overflow-hidden text-center">
                {{-- Success banner --}}
                <div class="bg-gradient-to-br from-brand-700 to-brand-900 px-8 py-12 text-white">
                    <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-gold-500/20 ring-4 ring-gold-500/30"
                         x-data x-init="$el.animate([{transform:'scale(.6)',opacity:0},{transform:'scale(1)',opacity:1}],{duration:500,easing:'cubic-bezier(.2,.8,.2,1)'})">
                        <svg class="h-10 w-10 text-gold-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    </div>
                    <h1 class="font-serif text-3xl font-bold text-gold-400">Thank You!</h1>
                    <p class="mt-2 text-white/80">Your order has been placed successfully.</p>
                    <p class="mt-4 inline-block rounded-full bg-white/10 px-4 py-1 text-sm">Order #{{ $order->order_number }}</p>
                </div>

                {{-- Summary --}}
                <div class="px-8 py-8 text-left">
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-400">Name</p>
                            <p class="font-medium text-ink">{{ $order->customer_name }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400">Phone</p>
                            <p class="font-medium text-ink">{{ $order->phone }}</p>
                        </div>
                        <div class="col-span-2">
                            <p class="text-gray-400">Shipping Address</p>
                            <p class="font-medium text-ink">{{ $order->address }}, {{ $order->city }}{{ $order->state ? ', '.$order->state : '' }}, {{ $order->country }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400">Payment</p>
                            <p class="font-medium text-ink">Cash on Delivery</p>
                        </div>
                        <div>
                            <p class="text-gray-400">Total</p>
                            <p class="font-semibold text-brand-700">{{ money($order->total) }}</p>
                        </div>
                    </div>

                    <hr class="my-6 border-gray-200">

                    <div class="space-y-3">
                        @foreach($order->items as $item)
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ $item->name }} × {{ $item->quantity }}</span>
                                <span class="font-medium">{{ money($item->subtotal) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <hr class="my-6 border-gray-200">
                    <dl class="space-y-1 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-500">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                        @if($order->shipping_amount > 0)
                            <div class="flex justify-between"><dt class="text-gray-500">Shipping</dt><dd>{{ money($order->shipping_amount) }}</dd></div>
                        @endif
                        @if($order->tax_amount > 0)
                            <div class="flex justify-between"><dt class="text-gray-500">Tax</dt><dd>{{ money($order->tax_amount) }}</dd></div>
                        @endif
                        <div class="flex justify-between pt-1 text-base font-bold"><dt>Total</dt><dd class="text-brand-700">{{ money($order->total) }}</dd></div>
                    </dl>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('dashboard.index') }}" class="btn-gold group flex-1"><span>Go to Dashboard</span></a>
                        <a href="{{ route('home') }}" class="btn-outline flex-1">Continue Shopping</a>
                    </div>

                    @php $waThanks = whatsapp_link('Assalam o Alaikum! I just placed order #' . $order->order_number . '. I have a question.'); @endphp
                    @if($waThanks)
                        <a href="{{ $waThanks }}" target="_blank" rel="noopener"
                           class="mt-4 flex items-center justify-center gap-2 text-sm font-semibold text-[#128C7E] transition hover:underline">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.516 5.26l-.999 3.648 3.972-1.607zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.372-.025-.521-.075-.149-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            Any questions? Chat with us on WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Marketing: Purchase / CompletePayment event (fires once per order) --}}
        @php
            $pcContents = $order->items->map(fn ($it) => [
                'id' => $it->product_id, 'name' => $it->name,
                'quantity' => $it->quantity, 'price' => $it->price,
            ])->all();
        @endphp
        <x-track-event event="CompletePayment" :value="$order->total"
            :currency="$order->currency ?: 'PKR'" :contents="$pcContents" :once="$order->order_number" />
    </section>

</x-storefront>
