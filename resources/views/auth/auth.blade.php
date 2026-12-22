@extends('layouts.app')

@section('title', $tab === 'login' ? 'Login' : 'Create Account')

@section('content')
    @php
        $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none';
    @endphp

    <div class="mx-auto my-8 grid max-w-5xl overflow-hidden border border-sand bg-white lg:my-12 lg:grid-cols-2">

        {{-- Left panel (desktop only) --}}
        <div class="hidden flex-col justify-center bg-ink p-12 lg:flex">
            <h2 class="font-serif text-4xl text-ivory">Welcome to</h2>
            <p class="font-serif text-5xl tracking-[0.15em] text-gold">{{ $store['store_name'] }}</p>
            <p class="mt-4 text-sm text-ivory/70">Sign in to continue your fashion journey.</p>
            <span class="mt-8 h-px w-12 bg-gold"></span>
        </div>

        {{-- Form --}}
        <div class="p-6 sm:p-10">
            <div class="mb-8 grid grid-cols-2 border-b border-sand text-center text-sm">
                <a href="{{ route('login') }}"
                    class="-mb-px border-b-2 pb-3 {{ $tab === 'login' ? 'border-gold font-medium text-ink' : 'border-transparent text-muted' }}">Login</a>
                <a href="{{ route('register') }}"
                    class="-mb-px border-b-2 pb-3 {{ $tab === 'register' ? 'border-gold font-medium text-ink' : 'border-transparent text-muted' }}">Register</a>
            </div>

            @if ($tab === 'login')
                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="mb-1 block text-sm text-ink">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            class="{{ $input }}">
                        @error('email')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1 block text-sm text-ink">Password</label>
                        <input id="password" type="password" name="password" required class="{{ $input }}">
                        @error('password')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="remember" class="accent-ink"> Remember me
                    </label>

                    <x-button type="submit" class="w-full">Login</x-button>

                    <p class="text-center text-sm text-muted">
                        Don't have an account? <a href="{{ route('register') }}"
                            class="font-medium text-ink hover:underline">Register</a>
                    </p>
                </form>
            @else
                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="mb-1 block text-sm text-ink">Full Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                            class="{{ $input }}">
                        @error('name')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-1 block text-sm text-ink">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="{{ $input }}">
                        @error('email')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1 block text-sm text-ink">Password <span class="text-muted">(min 8
                                characters)</span></label>
                        <input id="password" type="password" name="password" required class="{{ $input }}">
                        @error('password')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1 block text-sm text-ink">Confirm Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required
                            class="{{ $input }}">
                    </div>

                    <x-button type="submit" class="w-full">Create Account</x-button>

                    <p class="text-center text-sm text-muted">
                        Already have an account? <a href="{{ route('login') }}"
                            class="font-medium text-ink hover:underline">Login</a>
                    </p>
                </form>
            @endif
        </div>
    </div>
@endsection