@extends('layouts.admin')

@section('title', 'Discounts')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-3xl">Discounts</h1>
        <x-button :href="route('admin.discounts.create')">+ New Discount</x-button>
    </div>

    <p class="mt-2 max-w-2xl text-sm text-muted">
        Only one discount applies to a product (never stacked). Priority: Product, then Category, then Storewide.
        On the same level the highest percent wins.
    </p>

    <div class="mt-6 overflow-x-auto border border-sand bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sand bg-sand/40 text-xs uppercase tracking-wider text-muted">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Applies to</th>
                    <th class="px-4 py-3">Percent</th>
                    <th class="px-4 py-3">Period</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse ($discounts as $discount)
                                    @php
                    $badge = match ($discount->status) {
                        'running' => 'bg-green-100 text-green-800',
                        'scheduled' => 'bg-blue-100 text-blue-800',
                        'expired' => 'bg-gray-200 text-gray-700',
                        default => 'bg-red-100 text-red-800',
                    };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-ink">{{ $discount->name }}</td>
                                        <td class="px-4 py-3">
                                            @if ($discount->type === 'store') Whole store
                                            @elseif ($discount->type === 'category') Category: {{ $discount->category?->name }}
                                            @else Product: {{ $discount->product?->name }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">{{ $discount->percent }}%{{ $discount->percent === 100 ? ' (free)' : '' }}</td>
                                        <td class="px-4 py-3 text-xs text-muted">
                                        {{ \App\Support\LocalTime::format($discount->starts_at) ?? 'No start' }}<br>
                                        {{ \App\Support\LocalTime::format($discount->ends_at) ?? 'No end' }}
                                        </td>
                                        <td class="px-4 py-3"><span
                                                class="rounded-full px-2 py-1 text-xs font-medium {{ $badge }}">{{ ucfirst($discount->status) }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center justify-end gap-3">
                                                <form method="POST" action="{{ route('admin.discounts.toggle', $discount) }}">
                                                    @csrf @method('PATCH')
                                                    <button type="submit"
                                                        class="text-gold-dark hover:underline">{{ $discount->is_active ? 'Deactivate' : 'Activate' }}</button>
                                                </form>
                                                <a href="{{ route('admin.discounts.edit', $discount) }}"
                                                    class="text-ink hover:underline">Edit</a>
                                                <form method="POST" action="{{ route('admin.discounts.destroy', $discount) }}"
                                                    onsubmit="return confirm('Delete this discount?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-red-700 hover:underline">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted">No discounts yet. Create your first one.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $discounts->links() }}</div>
@endsection