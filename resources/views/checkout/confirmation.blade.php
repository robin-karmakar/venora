@extends('layouts.app')

@section('title', 'Order Placed')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">

        <div class="border border-sand bg-white px-6 py-10 text-center">
            <svg class="mx-auto h-14 w-14 text-green-600" fill="none" stroke="currentColor" stroke-width="1.4"
                viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12.5l2.7 2.7L16 9.5" />
            </svg>
            <h1 class="mt-4 text-3xl">Order Placed!</h1>
            <p class="mt-2 text-sm text-muted">Thank you for shopping with us. We will contact you to confirm your delivery.
            </p>
            <p class="mt-4 text-sm">Order number</p>
            <p class="font-serif text-2xl tracking-wider text-ink">{{ $order->order_number }}</p>
        </div>

        <div class="mt-6 border border-sand bg-white p-6">
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Items</h2>

            <ul class="mt-4 divide-y divide-sand text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3">
                        <div>
                            <p class="font-medium text-ink">{{ $item->product_name }}</p>
                            <p class="text-xs text-muted">
                                @if ($item->size) Size: {{ $item->size }} @endif
                                @if ($item->size && $item->color) | @endif
                                @if ($item->color) Color: {{ $item->color }} @endif
                            </p>
                            <p class="text-xs text-muted">Qty {{ $item->quantity }} ×
                                {{ \App\Support\Money::format($item->price) }}</p>
                        </div>
                        <p class="font-medium text-ink">{{ \App\Support\Money::format($item->price * $item->quantity) }}</p>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-4 space-y-3 border-t border-sand pt-4 text-sm">
                <div class="flex justify-between">
                    <dt>Subtotal</dt>
                    <dd>{{ \App\Support\Money::format($order->subtotal) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt>Shipping</dt>
                    <dd>{{ $order->shipping_charge > 0 ? \App\Support\Money::format($order->shipping_charge) : 'Free' }}
                    </dd>
                </div>
                <div class="flex justify-between border-t border-sand pt-3 text-base font-semibold text-ink">
                    <dt>Total (pay on delivery)</dt>
                    <dd>{{ \App\Support\Money::format($order->total) }}</dd>
                </div>
            </dl>
        </div>

        <div class="mt-6 grid gap-6 border border-sand bg-white p-6 text-sm sm:grid-cols-2">
            <div>
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Deliver to</h2>
                <p class="mt-3 font-medium text-ink">{{ $order->customer_name }}</p>
                <p class="text-muted">{{ $order->phone }}</p>
                <p class="mt-1 whitespace-pre-line">{{ $order->address }}</p>
            </div>
            <div>
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Payment</h2>
                <p class="mt-3">Cash on Delivery</p>
                <p class="text-muted">Status: {{ ucfirst($order->status) }}</p>
            </div>
        </div>

        <div class="mt-8 text-center">
            <x-button :href="route('products.index')" variant="outline">Continue Shopping →</x-button>
        </div>
    </div>
@endsection