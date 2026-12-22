@extends('layouts.admin')

@section('title', 'Shipping Settings')

@section('content')
    @php $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none'; @endphp

    <h1 class="text-3xl">Shipping Settings</h1>
    <p class="mt-2 max-w-2xl text-sm text-muted">Free shipping is checked against the cart total after discounts.</p>

    <form method="POST" action="{{ route('admin.shipping.update') }}"
        class="mt-6 max-w-xl space-y-5 border border-sand bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="shipping_charge" class="mb-1 block text-sm">Standard shipping charge ({{ \App\Support\Money::symbol() }})</label>
            <input id="shipping_charge" type="number" step="0.01" min="0" name="shipping_charge"
                value="{{ old('shipping_charge', $rules['charge']) }}" required class="{{ $input }}">
            @error('shipping_charge')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="free_shipping_enabled" value="1" class="accent-ink" @checked(old() ? (bool) old('free_shipping_enabled') : $rules['free_enabled'])> Enable free shipping
        </label>

        <div>
            <label for="free_shipping_min_amount" class="mb-1 block text-sm">Minimum order for free shipping ({{ \App\Support\Money::symbol() }})</label>
            <input id="free_shipping_min_amount" type="number" step="0.01" min="0" name="free_shipping_min_amount"
                value="{{ old('free_shipping_min_amount', $rules['free_min']) }}" required class="{{ $input }}">
            @error('free_shipping_min_amount')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <x-button type="submit">Save Settings</x-button>
    </form>
@endsection