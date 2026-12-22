@extends('layouts.admin')

@section('title', 'Store Settings')

@section('content')
    @php
        $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none';
    @endphp

    <h1 class="text-3xl">Store Settings</h1>
    <p class="mt-2 max-w-2xl text-sm text-muted">
        Your store name, contact details, social links and currency. Empty social links are hidden on the website.
    </p>

    <form method="POST" action="{{ route('admin.store.update') }}" class="mt-6 max-w-2xl space-y-8">
        @csrf
        @method('PUT')

        {{-- Brand --}}
        <section class="space-y-5 border border-sand bg-white p-6">
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Brand</h2>

            <div>
                <label for="store_name" class="mb-1 block text-sm">Store name</label>
                <input id="store_name" name="store_name" value="{{ old('store_name', $settings['store_name']) }}" required
                    class="{{ $input }}">
                @error('store_name')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="store_tagline" class="mb-1 block text-sm">Tagline (shown in the footer)</label>
                <input id="store_tagline" name="store_tagline"
                    value="{{ old('store_tagline', $settings['store_tagline']) }}" class="{{ $input }}">
                @error('store_tagline')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
        </section>

        {{-- Contact --}}
        <section class="space-y-5 border border-sand bg-white p-6">
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Contact</h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="store_phone" class="mb-1 block text-sm">Phone</label>
                    <input id="store_phone" name="store_phone" value="{{ old('store_phone', $settings['store_phone']) }}"
                        placeholder="+8801700000000" class="{{ $input }}">
                    @error('store_phone')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="store_email" class="mb-1 block text-sm">Email</label>
                    <input id="store_email" type="email" name="store_email"
                        value="{{ old('store_email', $settings['store_email']) }}" class="{{ $input }}">
                    @error('store_email')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="store_address" class="mb-1 block text-sm">Address</label>
                <input id="store_address" name="store_address"
                    value="{{ old('store_address', $settings['store_address']) }}" class="{{ $input }}">
                @error('store_address')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
        </section>

        {{-- Social --}}
        <section class="space-y-5 border border-sand bg-white p-6">
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Social links</h2>
            <p class="-mt-2 text-xs text-muted">Leave a field empty to hide its icon. Links must start with https://</p>

            <div>
                <label for="social_facebook" class="mb-1 block text-sm">Facebook</label>
                <input id="social_facebook" name="social_facebook"
                    value="{{ old('social_facebook', $settings['social_facebook']) }}"
                    placeholder="https://facebook.com/yourpage" class="{{ $input }}">
                @error('social_facebook')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="social_instagram" class="mb-1 block text-sm">Instagram</label>
                <input id="social_instagram" name="social_instagram"
                    value="{{ old('social_instagram', $settings['social_instagram']) }}"
                    placeholder="https://instagram.com/yourpage" class="{{ $input }}">
                @error('social_instagram')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="social_youtube" class="mb-1 block text-sm">YouTube</label>
                <input id="social_youtube" name="social_youtube"
                    value="{{ old('social_youtube', $settings['social_youtube']) }}"
                    placeholder="https://youtube.com/@yourchannel" class="{{ $input }}">
                @error('social_youtube')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="social_whatsapp" class="mb-1 block text-sm">WhatsApp (number or link)</label>
                <input id="social_whatsapp" name="social_whatsapp"
                    value="{{ old('social_whatsapp', $settings['social_whatsapp']) }}"
                    placeholder="+8801700000000 or https://wa.me/8801700000000" class="{{ $input }}">
                @error('social_whatsapp')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
        </section>

        {{-- Policy and money --}}
        <section class="space-y-5 border border-sand bg-white p-6">
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-ink">Returns and currency</h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="return_days" class="mb-1 block text-sm">Return period (days)</label>
                    <input id="return_days" type="number" min="0" max="365" name="return_days"
                        value="{{ old('return_days', $settings['return_days']) }}" required class="{{ $input }}">
                    @error('return_days')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="currency_symbol" class="mb-1 block text-sm">Currency symbol</label>
                    <input id="currency_symbol" name="currency_symbol" maxlength="5"
                        value="{{ old('currency_symbol', $settings['currency_symbol']) }}" required class="{{ $input }}">
                    <p class="mt-1 text-xs text-muted">Only the symbol changes (৳, $, ₹...). Amounts are not converted.</p>
                    @error('currency_symbol')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <x-button type="submit">Save Settings</x-button>
    </form>
@endsection