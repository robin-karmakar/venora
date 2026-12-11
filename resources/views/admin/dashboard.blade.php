@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1 class="text-3xl">Admin Panel</h1>
    <p class="mt-1 text-sm text-muted">Product, order and report modules arrive in Phase 4.</p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('admin.discounts.index') }}" class="border border-sand bg-white p-6 hover:border-gold">
            <p class="text-sm text-muted">Discounts</p>
            <p class="mt-1 font-serif text-3xl text-ink">{{ $runningDiscounts }} running now</p>
            <p class="mt-3 text-sm text-gold-dark">Manage discounts →</p>
        </a>
        <a href="{{ route('admin.shipping.edit') }}" class="border border-sand bg-white p-6 hover:border-gold">
            <p class="text-sm text-muted">Shipping</p>
            <p class="mt-1 font-serif text-3xl text-ink">{{ \App\Support\Money::bdt($shipping['charge']) }} standard</p>
            <p class="mt-3 text-sm text-gold-dark">
                {{ $shipping['free_enabled'] ? 'Free over ' . \App\Support\Money::bdt($shipping['free_min']) : 'Free shipping is off' }}
                · Edit →
            </p>
        </a>
    </div>
@endsection