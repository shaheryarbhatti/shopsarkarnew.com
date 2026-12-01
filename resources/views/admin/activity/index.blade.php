<x-admin title="Visitor Activity" active="activity">

    {{-- ===== Stat cards ===== --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @php
            // Literal class strings so Tailwind's scanner picks them up.
            $cards = [
                ['label' => 'Add to Cart',      'value' => $stats['add_to_cart'],   'accent' => 'bg-amber-400'],
                ['label' => 'Reached Checkout', 'value' => $stats['checkout_view'], 'accent' => 'bg-blue-400'],
                ['label' => 'Placed Order',     'value' => $stats['place_order'],   'accent' => 'bg-emerald-400'],
                ['label' => 'Pending Location', 'value' => $stats['pending_geo'],   'accent' => 'bg-gray-400'],
            ];
        @endphp
        @foreach($cards as $c)
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wider text-gray-400">{{ $c['label'] }}</p>
                <p class="mt-2 text-3xl font-bold text-ink">{{ number_format($c['value']) }}</p>
                <span class="mt-2 inline-block h-1 w-10 rounded-full {{ $c['accent'] }}"></span>
            </div>
        @endforeach
    </div>

    {{-- ===== Toolbar ===== --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex flex-1 flex-wrap items-center gap-2">
            <div class="relative flex-1 min-w-[200px]">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3m1.8-4.45a6.25 6.25 0 11-12.5 0 6.25 6.25 0 0112.5 0z"/></svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search IP, city, customer…"
                       class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm focus:border-gold-400 focus:ring-gold-400">
            </div>
            <select name="event" onchange="this.form.submit()"
                    class="rounded-xl border border-gray-200 bg-white py-2.5 pl-3 pr-8 text-sm focus:border-gold-400 focus:ring-gold-400">
                <option value="">All events</option>
                <option value="add_to_cart"   @selected(request('event')==='add_to_cart')>Add to Cart</option>
                <option value="checkout_view" @selected(request('event')==='checkout_view')>Reached Checkout</option>
                <option value="place_order"   @selected(request('event')==='place_order')>Placed Order</option>
            </select>
            <button class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">Filter</button>
            @if(request('search') || request('event'))
                <a href="{{ route('admin.activity.index') }}" class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-500 hover:bg-gray-50">Reset</a>
            @endif
        </form>

        <div class="flex items-center gap-2">
            {{-- Export CSV (keeps the current filters) --}}
            <a href="{{ route('admin.activity.export', request()->only('event', 'search')) }}"
               class="flex items-center gap-2 rounded-xl border border-brand-100 bg-brand-50 px-4 py-2.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-100">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Export CSV
            </a>

            {{-- Resolve location button --}}
            <form method="POST" action="{{ route('admin.activity.geo') }}">
                @csrf
                <button class="flex items-center gap-2 rounded-xl border border-gold-300 bg-gold-50 px-4 py-2.5 text-sm font-semibold text-gold-600 transition hover:bg-gold-100"
                        @if($stats['pending_geo'] === 0) disabled class="opacity-50" @endif>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    Resolve Locations @if($stats['pending_geo'] > 0)({{ $stats['pending_geo'] }})@endif
                </button>
            </form>

            {{-- Clear log --}}
            <form method="POST" action="{{ route('admin.activity.clear') }}"
                  onsubmit="return confirm('Clear the entire visitor activity log? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <button class="flex items-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-500 transition hover:bg-red-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                    Clear
                </button>
            </form>
        </div>
    </div>

    {{-- ===== Table ===== --}}
    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-xs uppercase tracking-wider text-gray-400">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Event</th>
                        <th class="px-5 py-3 font-semibold">Visitor</th>
                        <th class="px-5 py-3 font-semibold">IP Address</th>
                        <th class="px-5 py-3 font-semibold">Location</th>
                        <th class="px-5 py-3 font-semibold">Details</th>
                        <th class="px-5 py-3 font-semibold">When</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($logs as $log)
                        <tr class="transition hover:bg-gold-500/[0.03]">
                            {{-- Event badge (literal classes so Tailwind compiles them) --}}
                            @php
                                $badge = [
                                    'amber'   => ['wrap' => 'bg-amber-50 text-amber-600',     'dot' => 'bg-amber-500'],
                                    'blue'    => ['wrap' => 'bg-blue-50 text-blue-600',       'dot' => 'bg-blue-500'],
                                    'emerald' => ['wrap' => 'bg-emerald-50 text-emerald-600', 'dot' => 'bg-emerald-500'],
                                    'gray'    => ['wrap' => 'bg-gray-50 text-gray-600',       'dot' => 'bg-gray-500'],
                                ][$log->eventColor()] ?? ['wrap' => 'bg-gray-50 text-gray-600', 'dot' => 'bg-gray-500'];
                            @endphp
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge['wrap'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $log->eventLabel() }}
                                </span>
                            </td>
                            {{-- Visitor --}}
                            <td class="px-5 py-3.5">
                                @if($log->user)
                                    <span class="block font-medium text-ink">{{ $log->user->name }}</span>
                                    <span class="block truncate text-xs text-gray-400">{{ $log->user->email }}</span>
                                @else
                                    <span class="text-gray-400">Guest</span>
                                @endif
                            </td>
                            {{-- IP --}}
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="rounded-md bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-600">{{ $log->ip ?? '—' }}</span>
                            </td>
                            {{-- Location --}}
                            <td class="whitespace-nowrap px-5 py-3.5 text-gray-600">
                                @if($log->location())
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="h-3.5 w-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                        {{ $log->location() }}
                                    </span>
                                @elseif($log->geo_resolved)
                                    <span class="text-xs text-gray-300">Unknown</span>
                                @else
                                    <span class="text-xs italic text-gray-300">not resolved</span>
                                @endif
                            </td>
                            {{-- Details (from meta) --}}
                            <td class="px-5 py-3.5 text-xs text-gray-500">
                                @php $m = $log->meta ?? []; @endphp
                                @if($log->event === 'add_to_cart')
                                    {{ $m['product'] ?? 'Product' }} <span class="text-gray-400">× {{ $m['qty'] ?? 1 }}</span>
                                    @if(!empty($m['buy_now']))<span class="ml-1 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-500">Buy Now</span>@endif
                                @elseif($log->event === 'checkout_view')
                                    {{ $m['items'] ?? 0 }} item(s) · {{ money($m['subtotal'] ?? 0) }}
                                @elseif($log->event === 'place_order')
                                    <a href="{{ isset($m['order_id']) ? route('admin.orders.show', $m['order_id']) : '#' }}" class="font-semibold text-gold-600 hover:underline">#{{ $m['order_number'] ?? '—' }}</a>
                                    <span class="text-gray-400">· {{ money($m['total'] ?? 0) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            {{-- When --}}
                            <td class="whitespace-nowrap px-5 py-3.5 text-gray-500">
                                <span class="block">{{ $log->created_at?->diffForHumans() }}</span>
                                <span class="block text-[11px] text-gray-300">{{ $log->created_at?->format('d M Y, g:i A') }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <svg class="mx-auto mb-3 h-10 w-10 text-gray-200" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <p class="text-sm text-gray-400">No activity recorded yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-gray-400">
        Logs are written <strong>after</strong> the page loads, so they never slow the shopper. Locations are looked up offline — click
        <span class="font-medium text-gold-600">Resolve Locations</span> or run <code class="rounded bg-gray-100 px-1">php artisan activity:resolve-geo</code>.
    </p>

</x-admin>
