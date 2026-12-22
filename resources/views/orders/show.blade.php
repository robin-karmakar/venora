@extends('layouts.app')

@section('title', 'Order ' . $order->order_number)

@section('content')
    @php
        $badge = match ($order->status) {
            'delivered' => 'bg-green-100 text-green-800',
            'shipped' => 'bg-blue-100 text-blue-800',
            'confirmed' => 'bg-sand text-gold-dark',
            'cancelled' => 'bg-red-100 text-red-800',
            default => 'bg-gray-200 text-gray-700',
        };
        $canCancel = in_array($order->status, ['pending', 'confirmed'], true);
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-8">
        <a href="{{ route('orders.index') }}" class="text-sm text-gold-dark hover:underline">← My Orders</a>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl">{{ $order->order_number }}</h1>
                <p class="text-xs text-muted">Placed {{ \App\Support\LocalTime::format($order->created_at, 'd M Y, H:i') }}
                </p>
            </div>
            <span class="rounded-full px-3 py-1 text-sm font-medium {{ $badge }}">{{ ucfirst($order->status) }}</span>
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
                    <dt>Total</dt>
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
            </div>
        </div>

        @if ($canCancel)
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-6"
                onsubmit="return confirm('Cancel this order? This cannot be undone.');">
                @csrf
                <button type="submit"
                    class="border border-red-700 px-5 py-3 text-sm font-medium text-red-700 transition hover:bg-red-700 hover:text-white">
                    Cancel Order
                </button>
            </form>
        @elseif ($order->status !== 'cancelled' && $order->status !== 'delivered')
            <p class="mt-6 text-xs text-muted">This order has been shipped and can no longer be cancelled online. Please contact
                us.</p>
        @endif
    </div>
@endsection