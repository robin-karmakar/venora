@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    @php
        $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none';
    @endphp

    <div class="mx-auto max-w-7xl px-4 py-8">
        <h1 class="text-3xl">Checkout</h1>

        <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_380px]">

            {{-- Delivery details --}}
            <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}"
                class="space-y-5 border border-sand bg-white p-6">
                @csrf

                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Delivery Details</h2>

                <div>
                    <label for="customer_name" class="mb-1 block text-sm">Full Name</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name', $user->name) }}" required
                        class="{{ $input }}">
                    @error('customer_name')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="mb-1 block text-sm">Phone Number</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required
                        placeholder="+8801700000000" class="{{ $input }}">
                    @error('phone')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="address" class="mb-1 block text-sm">Delivery Address</label>
                    <textarea id="address" name="address" rows="4" required
                        placeholder="House, road, area, city, postal code"
                        class="{{ $input }}">{{ old('address') }}</textarea>
                    @error('address')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="mb-2 text-sm">Payment Method</p>
                    <label class="flex items-center gap-3 border border-ink bg-ivory px-4 py-3 text-sm">
                        <input type="radio" checked disabled class="accent-ink">
                        <span>Cash on Delivery <span class="text-muted">(pay when you receive your order)</span></span>
                    </label>
                </div>

                <x-button id="place-order" type="submit" class="w-full">Place Order →</x-button>
            </form>

            {{-- Summary (calculated by the server) --}}
            <aside class="h-fit border border-sand bg-white p-6">
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Order Summary</h2>

                <ul class="mt-4 divide-y divide-sand">
                    @foreach ($cart['lines'] as $line)
                        <li class="flex gap-3 py-3 text-sm">
                            <div class="aspect-[4/5] w-14 shrink-0 overflow-hidden bg-sand">
                                @if ($line['product']->primary_image_url)
                                    <img src="{{ $line['product']->primary_image_url }}" alt="" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-ink">{{ $line['product']->name }}</p>
                                <p class="text-xs text-muted">
                                    @if ($line['size']) Size: {{ $line['size'] }} @endif
                                    @if ($line['size'] && $line['color']) | @endif
                                    @if ($line['color']) Color: {{ $line['color'] }} @endif
                                </p>
                                <p class="text-xs text-muted">Qty {{ $line['quantity'] }} ×
                                    {{ \App\Support\Money::format($line['unit_price']) }}</p>
                            </div>
                            <p class="font-medium text-ink">{{ \App\Support\Money::format($line['line_total']) }}</p>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-4 space-y-3 border-t border-sand pt-4 text-sm">
                    <div class="flex justify-between">
                        <dt>Subtotal</dt>
                        <dd>{{ \App\Support\Money::format($cart['subtotal']) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Shipping</dt>
                        <dd>{{ $cart['shipping'] > 0 ? \App\Support\Money::format($cart['shipping']) : 'Free' }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-sand pt-3 text-base font-semibold text-ink">
                        <dt>Total</dt>
                        <dd>{{ \App\Support\Money::format($cart['total']) }}</dd>
                    </div>
                </dl>

                <a href="{{ route('cart.index') }}" class="mt-4 block text-center text-sm text-gold-dark hover:underline">←
                    Back to cart</a>
            </aside>
        </div>
    </div>

    <script>
        // Convenience only: the real protection against double orders is on the server.
        document.getElementById('checkout-form').addEventListener('submit', function (event) {
            const button = document.getElementById('place-order');

            if (button.dataset.busy) {
                event.preventDefault();
                return;
            }

            button.dataset.busy = '1';
            button.disabled = true;
            button.textContent = 'Placing your order...';
        });
    </script>
@endsection