<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Premium Fashion') | {{ $store['store_name'] }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col">

    {{-- Announcement bar --}}
    <div class="bg-ink text-[11px] text-ivory sm:text-xs">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2.5">
            <span
                class="flex-1">{{ $freeShippingMin ? 'Free shipping on orders over ' . $freeShippingMin : 'Delivery across Bangladesh' }}</span>
            <span class="h-4 w-px bg-white/30"></span>
            <span
                class="flex-1 text-right">{{ $maxDiscount ? 'Up to ' . $maxDiscount . '% OFF' : 'Cash on Delivery available' }}</span>
        </div>
    </div>

    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-sand bg-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4">

            <div class="flex items-center gap-3">
                <button id="menu-btn" type="button" class="lg:hidden" aria-label="Open menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="{{ route('home') }}" class="font-serif text-2xl tracking-[0.2em] text-ink">{{ $store['store_name'] }}</a>
            </div>

            {{-- Desktop navigation --}}
            <nav class="hidden items-center gap-8 text-sm lg:flex">
                <a href="{{ route('home') }}"
                    class="border-b-2 py-5 {{ request()->routeIs('home') ? 'border-gold text-gold-dark' : 'border-transparent hover:text-gold-dark' }}">Home</a>

                {{-- Shop dropdown --}}
                <div class="group relative">
                    <a href="{{ route('products.index') }}"
                        class="flex items-center gap-1 border-b-2 py-5 {{ request()->routeIs('products.*') ? 'border-gold text-gold-dark' : 'border-transparent hover:text-gold-dark' }}">
                        Shop <span class="text-[10px]">▾</span>
                    </a>
                    <div
                        class="absolute left-0 top-full hidden min-w-48 border border-sand bg-white py-2 shadow-sm group-hover:block group-focus-within:block">
                        <a href="{{ route('products.index') }}" class="block px-4 py-2 hover:bg-ivory">All Products</a>
                        <a href="{{ route('products.index', ['sort' => 'newest']) }}"
                            class="block px-4 py-2 hover:bg-ivory">New Arrivals</a>
                        <a href="{{ route('products.index', ['sort' => 'price_asc']) }}"
                            class="block px-4 py-2 hover:bg-ivory">Price: Low to High</a>
                    </div>
                </div>

                {{-- Categories dropdown --}}
                <div class="group relative">
                    <button type="button" class="flex items-center gap-1 py-5 hover:text-gold-dark">
                        Categories <span class="text-[10px]">▾</span>
                    </button>
                    <div
                        class="absolute left-0 top-full hidden min-w-48 border border-sand bg-white py-2 shadow-sm group-hover:block group-focus-within:block">
                        @foreach ($navCategories as $cat)
                            <a href="{{ route('products.index', ['category' => $cat->slug]) }}"
                                class="block px-4 py-2 hover:bg-ivory">{{ $cat->name }}</a>
                        @endforeach
                    </div>
                </div>
            </nav>

            <div class="flex items-center gap-4">
                {{-- Desktop search --}}
                <form action="{{ route('products.index') }}" method="GET" class="relative hidden md:block">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..."
                        class="w-56 rounded-full bg-ivory py-2 pl-4 pr-10 text-sm placeholder:text-muted focus:outline-none focus:ring-1 focus:ring-ink">
                    <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2" aria-label="Search">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
                        </svg>
                    </button>
                </form>

                {{-- Mobile search icon --}}
                <button id="search-btn" type="button" class="md:hidden" aria-label="Search">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
                    </svg>
                </button>

                {{-- Account --}}
                @auth
                    <div class="group relative">
                        <button type="button" aria-label="Account">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" />
                            </svg>
                        </button>
                        <div class="absolute right-0 top-full hidden pt-4 group-hover:block group-focus-within:block">
                            <div class="min-w-48 border border-sand bg-white py-2 text-sm shadow-sm">
                                <p class="px-4 py-2 text-xs text-muted">Hello, {{ auth()->user()->name }}</p>
                                <a href="{{ route('orders.index') }}" class="block px-4 py-2 hover:bg-ivory">My Orders</a>                                
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 hover:bg-ivory">Admin Panel</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="block w-full px-4 py-2 text-left hover:bg-ivory">Logout</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" aria-label="Login">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" />
                        </svg>
                    </a>
                @endauth

                {{-- Cart --}}
                <a href="{{ route('cart.index') }}" aria-label="Cart" class="relative">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M6 8h12l1 12H5L6 8zM9 8V6a3 3 0 016 0v2" />
                    </svg>
                    <span
                        class="absolute -right-2 -top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] text-white">{{ $cartCount }}</span>
                </a>
            </div>
        </div>

        {{-- Mobile search bar --}}
        <div id="mobile-search" class="hidden border-t border-sand px-4 py-3 md:hidden">
            <form action="{{ route('products.index') }}" method="GET">
                <input type="search" name="q" placeholder="Search products..."
                    class="w-full rounded-full bg-ivory px-4 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-ink">
            </form>
        </div>

        {{-- Mobile menu --}}
        <div id="mobile-menu" class="hidden space-y-3 border-t border-sand px-4 py-4 text-sm lg:hidden">
            <a href="{{ route('home') }}" class="block">Home</a>
            <a href="{{ route('products.index') }}" class="block">Shop</a>
            @foreach ($navCategories as $cat)
                <a href="{{ route('products.index', ['category' => $cat->slug]) }}"
                    class="block pl-3 text-muted">{{ $cat->name }}</a>
            @endforeach
            <a href="{{ route('cart.index') }}" class="block">Cart ({{ $cartCount }})</a>
            @auth
                <a href="{{ route('orders.index') }}" class="block">My Orders</a>            
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="block">Login</a>
                <a href="{{ route('register') }}" class="block">Register</a>
            @endauth
        </div>
    </header>
    {{-- Flash messages --}}
    @if (session('success') || session('error'))
        <div class="border-b border-sand text-sm {{ session('error') ? 'bg-red-50 text-red-800' : 'bg-sand/60 text-ink' }}">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3">
                <span>{{ session('error') ?? session('success') }}</span>
                @if (session('success') && !request()->routeIs('cart.index', 'orders.*'))
                    <a href="{{ route('cart.index') }}" class="shrink-0 font-medium text-gold-dark hover:underline">View cart
                        →</a>
                @endif
            </div>
        </div>
    @endif
    <main class="flex-1">
        @yield('content')
    </main>
     @php
// Footer data from the store settings
$returnDays = (int) ($store['return_days'] ?? 0);

$phone = trim($store['store_phone'] ?? '');
$phoneHref = $phone !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $phone) : null;

$whatsapp = trim($store['social_whatsapp'] ?? '');
$whatsappHref = $whatsapp === ''
    ? null
    : (str_starts_with(strtolower($whatsapp), 'https://')
        ? $whatsapp
        : 'https://wa.me/' . preg_replace('/\D/', '', $whatsapp));

// Empty link = icon is hidden
$socials = array_filter([
    'Facebook' => trim($store['social_facebook'] ?? ''),
    'Instagram' => trim($store['social_instagram'] ?? ''),
    'YouTube' => trim($store['social_youtube'] ?? ''),
    'WhatsApp' => $whatsappHref,
]);
    @endphp   

    {{-- Footer --}}
    <footer class="bg-ink text-ivory">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 py-10 lg:grid-cols-4 lg:py-12">
            <div class="col-span-2 lg:col-span-1">
                <p class="font-serif text-2xl tracking-[0.2em]">{{ $store['store_name'] }}</p>
                @if (! empty($store['store_tagline']))
                    <p class="mt-3 text-sm text-ivory/70">{{ $store['store_tagline'] }}</p>
                @endif

                @if ($socials)
                    <div class="mt-4 flex gap-3">
                        @foreach ($socials as $label => $href)
                            <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}"
                                class="flex h-8 w-8 items-center justify-center rounded-full border border-gold text-gold hover:bg-gold hover:text-white">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                    @switch($label)
                                        @case('Facebook')
                                            <path d="M15 4h-2a4 4 0 0 0-4 4v2H7v4h2v6h4v-6h2.5l.5-4h-3V8a1 1 0 0 1 1-1h2z" />
                                            @break
                                        @case('Instagram')
                                            <rect x="4" y="4" width="16" height="16" rx="5" />
                                            <circle cx="12" cy="12" r="3.5" />
                                            <circle cx="16.6" cy="7.4" r="0.6" fill="currentColor" />
                                            @break
                                        @case('YouTube')
                                            <rect x="3" y="6" width="18" height="12" rx="3" />
                                            <path d="M10 9.5v5l4.5-2.5z" />
                                            @break
                                        @case('WhatsApp')
                                            <path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 18.8L4 20z" />
                                            <path d="M9.2 9c0 3 2.8 5.8 5.8 5.8l1-1.4-1.9-1-.8.8a4 4 0 0 1-1.8-1.8l.8-.8-1-1.9z" />
                                            @break
                                    @endswitch
                                </svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div>
                <h4 class="mb-4 text-sm font-semibold text-gold">Shop</h4>
                <ul class="space-y-2 text-sm text-ivory/70">
                    <li><a href="{{ route('products.index') }}" class="hover:text-white">All Products</a></li>
                    @foreach ($navCategories as $cat)
                        <li><a href="{{ route('products.index', ['category' => $cat->slug]) }}"
                                class="hover:text-white">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4 class="mb-4 text-sm font-semibold text-gold">Customer Care</h4>
                <ul class="space-y-2 text-sm text-ivory/70">
                    @if ($freeShippingMin)
                        <li>Free shipping over {{ $freeShippingMin }}</li>
                    @endif
                    <li>Cash on Delivery</li>
                    @if ($returnDays > 0)
                        <li>Easy returns within {{ $returnDays }} {{ Str::plural('day', $returnDays) }}</li>
                    @endif
                </ul>
            </div>
            <div>
                <h4 class="mb-4 text-sm font-semibold text-gold">Contact</h4>
                <ul class="space-y-2 text-sm text-ivory/70">
                    @if (! empty($store['store_address']))
                        <li>{{ $store['store_address'] }}</li>
                    @endif
                    @if ($phoneHref)
                        <li><a href="{{ $phoneHref }}" class="hover:text-white">{{ $phone }}</a></li>
                    @endif
                    @if (! empty($store['store_email']))
                        <li><a href="mailto:{{ $store['store_email'] }}" class="hover:text-white">{{ $store['store_email'] }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-4 text-xs text-ivory/60 sm:flex-row">
                <span>© {{ date('Y') }} {{ $store['store_name'] }}. All rights reserved.</span>
                <span><a href="#" class="hover:text-white">Privacy Policy</a> | <a href="#"
                        class="hover:text-white">Terms &amp; Conditions</a></span>
            </div>
        </div>
    </footer>

</body>

</html>