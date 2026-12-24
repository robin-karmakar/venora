@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1 class="text-3xl">Dashboard</h1>

    {{-- Numbers --}}
    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="border border-sand bg-white p-5">
            <p class="text-xs uppercase tracking-wider text-muted">Revenue</p>
            <p class="mt-2 font-serif text-3xl text-ink">{{ \App\Support\Money::format($stats['revenue']) }}</p>
            <p class="mt-1 text-xs text-muted">Delivered: {{ \App\Support\Money::format($stats['delivered_revenue']) }}</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="border border-sand bg-white p-5 hover:border-gold">
            <p class="text-xs uppercase tracking-wider text-muted">Orders</p>
            <p class="mt-2 font-serif text-3xl text-ink">{{ $stats['orders'] }}</p>
            <p class="mt-1 text-xs text-muted">All time</p>
        </a>
        <a href="{{ route('admin.products.index') }}" class="border border-sand bg-white p-5 hover:border-gold">
            <p class="text-xs uppercase tracking-wider text-muted">Products</p>
            <p class="mt-2 font-serif text-3xl text-ink">{{ $stats['products'] }}</p>
            <p class="mt-1 text-xs text-muted">Active and inactive</p>
        </a>
        <div class="border border-sand bg-white p-5">
            <p class="text-xs uppercase tracking-wider text-muted">Customers</p>
            <p class="mt-2 font-serif text-3xl text-ink">{{ $stats['customers'] }}</p>
            <p class="mt-1 text-xs text-muted">Registered accounts</p>
        </div>
    </div>

    @if ($stats['pending'] > 0)
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}"
            class="mt-4 block border border-gold bg-sand/60 px-5 py-3 text-sm text-ink hover:bg-sand">
            <strong>{{ $stats['pending'] }}</strong> {{ Str::plural('order', $stats['pending']) }} waiting to be confirmed →
        </a>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_320px]">

        {{-- Recent orders --}}
        <div class="border border-sand bg-white">
            <div class="flex items-center justify-between border-b border-sand px-5 py-3">
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs text-gold-dark hover:underline">View all →</a>
            </div>

            @forelse ($recentOrders as $order)
                @php
                    $badge = match ($order->status) {
                        'delivered' => 'bg-green-100 text-green-800',
                        'shipped' => 'bg-blue-100 text-blue-800',
                        'confirmed' => 'bg-sand text-gold-dark',
                        'cancelled' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-200 text-gray-700',
                    };
                @endphp
                <a href="{{ route('admin.orders.show', $order) }}"
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-sand px-5 py-3 text-sm last:border-b-0 hover:bg-ivory">
                    <div>
                        <p class="font-medium text-ink">{{ $order->order_number }}</p>
                        <p class="text-xs text-muted">{{ $order->customer_name }} ·
                            {{ \App\Support\LocalTime::format($order->created_at, 'd M, H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span
                            class="rounded-full px-2 py-1 text-xs font-medium {{ $badge }}">{{ ucfirst($order->status) }}</span>
                        <span class="font-medium text-ink">{{ \App\Support\Money::format($order->total) }}</span>
                    </div>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-muted">No orders yet.</p>
            @endforelse
        </div>

        {{-- Low stock --}}
        <div class="h-fit border border-sand bg-white">
            <div class="flex items-center justify-between border-b border-sand px-5 py-3">
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Low Stock</h2>
                @if ($lowStockCount > 0)
                    <a href="{{ route('admin.products.index', ['status' => 'low']) }}"
                        class="text-xs text-gold-dark hover:underline">View all {{ $lowStockCount }} →</a>
                @endif
            </div>

            @forelse ($lowStock as $product)
                <a href="{{ route('admin.products.edit', $product) }}"
                    class="flex items-center justify-between gap-3 border-b border-sand px-5 py-3 text-sm last:border-b-0 hover:bg-ivory">
                    <span class="min-w-0 truncate text-ink">{{ $product->name }}</span>
                    <span class="shrink-0 font-semibold {{ $product->stock === 0 ? 'text-red-700' : 'text-gold-dark' }}">
                        {{ $product->stock === 0 ? 'Out of stock' : $product->stock . ' left' }}
                    </span>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-muted">All active products are well stocked.</p>
            @endforelse
        </div>
    </div>

    {{-- Shortcuts to settings (from Phase 3A) --}}
    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('admin.discounts.index') }}" class="border border-sand bg-white p-5 hover:border-gold">
            <p class="text-xs uppercase tracking-wider text-muted">Discounts</p>
            <p class="mt-1 font-serif text-2xl text-ink">{{ $runningDiscounts }} running now</p>
            <p class="mt-2 text-sm text-gold-dark">Manage discounts →</p>
        </a>
        <a href="{{ route('admin.shipping.edit') }}" class="border border-sand bg-white p-5 hover:border-gold">
            <p class="text-xs uppercase tracking-wider text-muted">Shipping</p>
            <p class="mt-1 font-serif text-2xl text-ink">{{ \App\Support\Money::format($shipping['charge']) }} standard</p>
            <p class="mt-2 text-sm text-gold-dark">
                {{ $shipping['free_enabled'] ? 'Free over ' . \App\Support\Money::format($shipping['free_min']) : 'Free shipping is off' }}
                · Edit →
            </p>
        </a>
    </div>
@endsection