@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <h1 class="text-3xl">Orders</h1>

    <form method="GET" class="mt-6 flex flex-wrap gap-3 text-sm">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Order number, name or phone"
            class="min-w-48 flex-1 border border-sand bg-white px-4 py-2 focus:border-ink focus:outline-none">
        <select name="status" class="border border-sand bg-white px-3 py-2">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <x-button type="submit" variant="outline" class="py-2">Filter</x-button>
    </form>

    <div class="mt-6 overflow-x-auto border border-sand bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sand bg-sand/40 text-xs uppercase tracking-wider text-muted">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Items</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse ($orders as $order)
                    @php
                        $badge = match ($order->status) {
                            'delivered' => 'bg-green-100 text-green-800',
                            'shipped' => 'bg-blue-100 text-blue-800',
                            'confirmed' => 'bg-sand text-gold-dark',
                            'cancelled' => 'bg-red-100 text-red-800',
                            default => 'bg-gray-200 text-gray-700',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $order->order_number }}</p>
                            <p class="text-xs text-muted">{{ \App\Support\LocalTime::format($order->created_at, 'd M Y, H:i') }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $order->customer_name }}</p>
                            <p class="text-xs text-muted">{{ $order->phone }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $order->items_count }}</td>
                        <td class="px-4 py-3 font-medium text-ink">{{ \App\Support\Money::format($order->total) }}</td>
                        <td class="px-4 py-3"><span
                                class="rounded-full px-2 py-1 text-xs font-medium {{ $badge }}">{{ ucfirst($order->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-ink hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>
@endsection