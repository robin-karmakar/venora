@extends('layouts.app')

@section('title', 'My Orders')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="text-3xl">My Orders</h1>

        @if ($orders->isEmpty())
            <div class="mt-8 border border-sand bg-white px-6 py-16 text-center">
                <h2 class="text-2xl">No orders yet</h2>
                <p class="mt-2 text-sm text-muted">When you place an order, it will appear here.</p>
                <x-button :href="route('products.index')" variant="outline" class="mt-6">Start Shopping →</x-button>
            </div>
        @else
            <div class="mt-6 divide-y divide-sand border border-sand bg-white">
                @foreach ($orders as $order)
                    @php
                        $badge = match ($order->status) {
                            'delivered' => 'bg-green-100 text-green-800',
                            'shipped' => 'bg-blue-100 text-blue-800',
                            'confirmed' => 'bg-sand text-gold-dark',
                            'cancelled' => 'bg-red-100 text-red-800',
                            default => 'bg-gray-200 text-gray-700',
                        };
                    @endphp
                    <a href="{{ route('orders.show', $order) }}"
                        class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-ivory">
                        <div>
                            <p class="font-medium text-ink">{{ $order->order_number }}</p>
                            <p class="text-xs text-muted">
                                {{ \App\Support\LocalTime::format($order->created_at, 'd M Y, H:i') }}
                                · {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span
                                class="rounded-full px-2 py-1 text-xs font-medium {{ $badge }}">{{ ucfirst($order->status) }}</span>
                            <span class="text-sm font-semibold text-ink">{{ \App\Support\Money::format($order->total) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection