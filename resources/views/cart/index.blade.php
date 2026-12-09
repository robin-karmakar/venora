@extends('layouts.app')

@section('title', 'Your Cart')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8">
        <h1 class="text-3xl">Your Cart</h1>

        @if ($cart['lines']->isEmpty())
            <div class="mt-8 border border-sand bg-white px-6 py-16 text-center">
                <svg class="mx-auto h-12 w-12 text-gold" fill="none" stroke="currentColor" stroke-width="1.3"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 8h12l1 12H5L6 8zM9 8V6a3 3 0 016 0v2" />
                </svg>
                <h2 class="mt-4 text-2xl">Your cart is empty</h2>
                <p class="mt-2 text-sm text-muted">Looks like you have not added anything yet.</p>
                <x-button :href="route('products.index')" variant="outline" class="mt-6">Start Shopping →</x-button>
            </div>
        @else
            <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_360px]">

                {{-- Items --}}
                <div class="divide-y divide-sand border border-sand bg-white">
                    @foreach ($cart['lines'] as $line)
                        @php $product = $line['product']; @endphp
                        <div class="flex gap-4 p-4 {{ $line['issue'] ? 'bg-red-50/50' : '' }}">

                            <div class="block aspect-[4/5] w-20 shrink-0 overflow-hidden bg-sand sm:w-24">
                                @if ($product && $product->primary_image_url)
                                    <a href="{{ route('products.show', $product) }}">
                                        <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}"
                                            class="h-full w-full object-cover">
                                    </a>
                                @endif
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        @if ($product)
                                            <a href="{{ route('products.show', $product) }}"
                                                class="text-sm font-medium text-ink hover:text-gold-dark">{{ $product->name }}</a>
                                        @else
                                            <span class="text-sm font-medium text-ink">Unavailable product</span>
                                        @endif
                                        <p class="mt-1 text-xs text-muted">
                                            @if ($line['size']) Size: {{ $line['size'] }} @endif
                                            @if ($line['size'] && $line['color']) | @endif
                                            @if ($line['color']) Color: {{ $line['color'] }} @endif
                                        </p>
                                        @if ($product)
                                            <p class="mt-1 text-sm">
                                                <span
                                                    class="font-medium text-ink">{{ \App\Support\Money::bdt($line['unit_price']) }}</span>
                                                @if ($product->has_discount)
                                                    <span
                                                        class="ml-1 text-xs text-muted line-through">{{ \App\Support\Money::bdt($product->reference_price) }}</span>
                                                @endif
                                            </p>
                                        @endif
                                    </div>

                                    {{-- Remove --}}
                                    <form method="POST" action="{{ route('cart.destroy', $line['key']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-muted hover:text-red-700" aria-label="Remove item">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6 7h12M9 7V5h6v2m-8 0l1 12h8l1-12" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>

                                @if ($line['issue'])
                                    <p class="mt-2 text-xs font-medium text-red-700">{{ $line['issue'] }}</p>
                                @endif

                                <div class="mt-auto flex items-center justify-between pt-3">
                                    {{-- Quantity: each button is a small form (no JavaScript needed) --}}
                                    <div class="flex items-center border border-sand">
                                        <form method="POST" action="{{ route('cart.update', $line['key']) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ $line['quantity'] - 1 }}">
                                            <button type="submit" class="px-3 py-1.5" aria-label="Decrease quantity">−</button>
                                        </form>
                                        <span class="w-8 text-center text-sm">{{ $line['quantity'] }}</span>
                                        <form method="POST" action="{{ route('cart.update', $line['key']) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ $line['quantity'] + 1 }}">
                                            <button type="submit" class="px-3 py-1.5" aria-label="Increase quantity">+</button>
                                        </form>
                                    </div>

                                    <p class="text-sm font-semibold text-ink">{{ \App\Support\Money::bdt($line['line_total']) }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Summary --}}
                <aside class="h-fit border border-sand bg-white p-6">
                    <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Order Summary</h2>

                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt>Subtotal ({{ $cart['count'] }} {{ Str::plural('item', $cart['count']) }})</dt>
                            <dd>{{ \App\Support\Money::bdt($cart['subtotal']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Shipping</dt>
                            <dd>{{ $cart['shipping'] > 0 ? \App\Support\Money::bdt($cart['shipping']) : 'Free' }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-sand pt-3 text-base font-semibold text-ink">
                            <dt>Total</dt>
                            <dd>{{ \App\Support\Money::bdt($cart['total']) }}</dd>
                        </div>
                    </dl>

                    @if ($cart['amount_to_free_shipping'])
                        <p class="mt-4 bg-sand/60 px-3 py-2 text-xs text-gold-dark">
                            Add {{ \App\Support\Money::bdt($cart['amount_to_free_shipping']) }} more to get free shipping.
                        </p>
                    @endif

                    @if ($cart['has_issues'])
                        <p class="mt-4 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                            Some items need your attention. Fix or remove them to continue.
                        </p>
                    @endif

                    <div class="mt-6">
                        {{-- The checkout route is created in Phase 3B; this button switches on automatically --}}
                        @if (Route::has('checkout') && $cart['can_checkout'])
                            <x-button :href="route('checkout')" class="w-full">Proceed to Checkout →</x-button>
                        @else
                            <x-button class="w-full" disabled>Proceed to Checkout →</x-button>
                        @endif
                    </div>

                    <a href="{{ route('products.index') }}"
                        class="mt-4 block text-center text-sm text-gold-dark hover:underline">Continue Shopping</a>
                </aside>
            </div>
        @endif
    </div>
@endsection