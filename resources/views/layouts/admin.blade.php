<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') | {{ $store['store_name'] }} Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-ivory">

    <header class="bg-ink text-ivory">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3 text-sm">
            <a href="{{ route('admin.dashboard') }}"
                class="font-serif text-xl tracking-[0.2em]">{{ $store['store_name'] }} <span
                    class="text-xs tracking-normal text-gold">Admin</span></a>
            <nav class="flex flex-wrap items-center gap-5">
                <a href="{{ route('admin.dashboard') }}"
                    class="{{ request()->routeIs('admin.dashboard') ? 'text-gold' : 'hover:text-gold' }}">Dashboard</a>
                <a href="{{ route('admin.categories.index') }}"
                    class="{{ request()->routeIs('admin.categories.*') ? 'text-gold' : 'hover:text-gold' }}">Categories</a>
                <a href="{{ route('admin.products.index') }}"
                    class="{{ request()->routeIs('admin.products.*') ? 'text-gold' : 'hover:text-gold' }}">Products</a>
                <a href="{{ route('admin.orders.index') }}"
                    class="{{ request()->routeIs('admin.orders.*') ? 'text-gold' : 'hover:text-gold' }}">Orders</a>
                <a href="{{ route('admin.discounts.index') }}"
                    class="{{ request()->routeIs('admin.discounts.*') ? 'text-gold' : 'hover:text-gold' }}">Discounts</a>
                <a href="{{ route('admin.shipping.edit') }}"
                    class="{{ request()->routeIs('admin.shipping.*') ? 'text-gold' : 'hover:text-gold' }}">Shipping</a>
                <a href="{{ route('admin.store.edit') }}"
                    class="{{ request()->routeIs('admin.store.*') ? 'text-gold' : 'hover:text-gold' }}">Store</a>
                <a href="{{ route('home') }}" class="text-ivory/70 hover:text-white">View Store</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-ivory/70 hover:text-white">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    @if (session('success') || session('error'))
        <div class="border-b border-sand text-sm {{ session('error') ? 'bg-red-50 text-red-800' : 'bg-sand/60 text-ink' }}">
            <div class="mx-auto max-w-6xl px-4 py-3">{{ session('error') ?? session('success') }}</div>
        </div>
    @endif

    <main class="mx-auto max-w-6xl px-4 py-8">
        @yield('content')
    </main>

</body>

</html>