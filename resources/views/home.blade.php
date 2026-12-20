@extends('layouts.app')

@section('title', 'Premium Fashion')

@section('content')

                                @php
    // Optional PNG images: put them in public/images/ and they appear automatically.
    $heroImage = file_exists(public_path('images/hero.png')) ? asset('images/hero.png') : null;
    $promoImage = file_exists(public_path('images/promo.png')) ? asset('images/promo.png') : null;
                                @endphp

                                {{-- Hero --}}
                                <section class="relative overflow-hidden bg-sand">
                                    @if ($heroImage)
                                        <img src="{{ $heroImage }}" alt="" class="absolute inset-0 h-full w-full object-cover object-right">
                                    @endif
                                    {{-- Beige fade on the left so the text is always readable --}}
                                    <div class="absolute inset-0 bg-linear-to-r from-sand via-sand/40 to-transparent"></div>

                                    <div class="relative mx-auto flex h-[280px] max-w-7xl items-center px-4 sm:h-[300px] lg:h-[340px]">
                                        <div class="w-[68%] lg:w-1/2">
                                            <p class="flex items-center gap-3 text-[10px] font-medium uppercase tracking-[0.15em] text-gold-dark sm:text-xs sm:tracking-[0.3em]">
                                                Premium Fashion Brand <span class="h-px w-10 bg-gold sm:w-14"></span>
                                            </p>
                                            <h1 class="mt-2 text-4xl leading-[1.05] sm:mt-3 sm:text-5xl lg:text-6xl">
                                                Discover<br><span class="text-gold">Your Style</span>
                                            </h1>
                                            <p class="mt-2 text-xs text-ink sm:mt-3 sm:text-lg">Quality. Elegance. VÉNORA.</p>
                                            <a href="{{ route('products.index') }}"
                                               class="mt-4 inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-medium text-white transition hover:bg-black/80 sm:mt-5 sm:px-6 sm:py-3 sm:text-sm">
                                                Shop the Collection →
                                            </a>
                                        </div>
                                    </div>
                                </section>

                                {{-- Benefits --}}
                                <section class="border-b border-sand bg-white">
                                    <div class="mx-auto grid max-w-7xl grid-cols-4 divide-x divide-sand px-2 py-4 lg:px-4">
                                        <div class="flex flex-col items-center gap-1 px-1 text-center lg:flex-row lg:justify-center lg:gap-3 lg:text-left">
                                            <svg class="h-7 w-7 shrink-0 lg:h-8 lg:w-8" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path d="M3 6h11v9H3zM14 9h4l3 3v3h-7z"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/></svg>
                                            <div><p class="text-[11px] font-medium text-ink lg:text-sm">{{ $freeShippingMin ? 'Free Shipping' : 'Fast Delivery' }}</p>
                                            <p class="text-[10px] text-muted lg:text-xs"> {{ $freeShippingMin ? 'On orders over ' . $freeShippingMin : 'Across Bangladesh' }}</p></div>                  
                                        </div>
                                        <div class="flex flex-col items-center gap-1 px-1 text-center lg:flex-row lg:justify-center lg:gap-3 lg:text-left">
                                            <svg class="h-7 w-7 shrink-0 lg:h-8 lg:w-8" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                                            <div><p class="text-[11px] font-medium text-ink lg:text-sm">Cash on Delivery</p><p class="text-[10px] text-muted lg:text-xs">Pay when you receive</p></div>
                                        </div>
                                        <div class="flex flex-col items-center gap-1 px-1 text-center lg:flex-row lg:justify-center lg:gap-3 lg:text-left">
                                            <svg class="h-7 w-7 shrink-0 lg:h-8 lg:w-8" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 14v-2a8 8 0 0116 0v2"/><rect x="3" y="14" width="4" height="6" rx="1"/><rect x="17" y="14" width="4" height="6" rx="1"/></svg>
                                            <div><p class="text-[11px] font-medium text-ink lg:text-sm">24/7 Support</p><p class="text-[10px] text-muted lg:text-xs">Always Here</p></div>
                                        </div>
                                        <div class="flex flex-col items-center gap-1 px-1 text-center lg:flex-row lg:justify-center lg:gap-3 lg:text-left">
                                            <svg class="h-7 w-7 shrink-0 lg:h-8 lg:w-8" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                            <div><p class="text-[11px] font-medium text-ink lg:text-sm">Easy Returns</p><p class="text-[10px] text-muted lg:text-xs">Within 7 Days</p></div>
                                        </div>
                                    </div>
                                </section>

                                {{-- Shop by Category --}}
                                <section class="mx-auto max-w-7xl px-4 pt-8 lg:pt-10">
                                    {{-- Mobile heading: title on the left, View All on the right --}}
                                    <div class="mb-4 flex items-center justify-between lg:hidden">
                                        <h2 class="text-2xl">Shop by Category</h2>
                                        <a href="{{ route('products.index') }}" class="text-sm font-medium text-gold-dark">View All →</a>
                                    </div>
                                    {{-- Desktop heading: centered with gold lines --}}
                                    <div class="mb-6 hidden items-center justify-center gap-4 lg:flex">
                                        <span class="h-px w-28 bg-gold"></span>
                                        <h2 class="text-3xl">Shop by Category</h2>
                                        <span class="h-px w-28 bg-gold"></span>
                                    </div>

                                    <div class="flex justify-between gap-2 lg:justify-center lg:gap-14">
                                        @foreach ($categories as $category)
                                            @php
        $catImage = file_exists(public_path("images/{$category->slug}.png")) ? asset("images/{$category->slug}.png") : null;
                                            @endphp
                                            <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group flex w-1/5 flex-col items-center text-center lg:w-28">
                                                <span class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-full bg-sand">
                                                    @if ($catImage)
                                                        <img src="{{ $catImage }}" alt="{{ $category->name }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-110">
                                                    @else
                                                        <span class="font-serif text-2xl text-gold lg:text-3xl">{{ mb_substr($category->name, 0, 1) }}</span>
                                                    @endif
                                                </span>
                                                <span class="mt-2 text-[11px] font-medium leading-tight text-ink group-hover:text-gold-dark sm:text-sm">{{ $category->name }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </section>

                                {{-- Featured Products (+ promo banner on desktop) --}}
                                <section class="mx-auto max-w-7xl px-4 pt-8 lg:pt-10">
                                    <div class="mb-4 flex items-center gap-4">
                                        <h2 class="text-2xl sm:text-3xl">Featured Products</h2>
                                        <span class="hidden h-px flex-1 bg-gold/40 lg:block"></span>
                                        <a href="{{ route('products.index') }}" class="ml-auto text-sm font-medium text-gold-dark hover:underline">View All →</a>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
                                        @foreach ($featured as $product)
                                            <x-product-card :product="$product" />
                                        @endforeach

                                    {{-- Promo banner: 5th column on desktop only --}}
                                    @if ($maxDiscount)
                                        <div class="relative hidden min-h-72 flex-col justify-center overflow-hidden bg-ink p-6 lg:flex" @if ($promoImage)
                                        style="background-image: url('{{ $promoImage }}'); background-size: cover; background-position: center;" @endif>
                                            <p class="break-words font-serif text-lg text-ivory">
                                                {{ $topDiscountName }} — Up to
                                            </p>
                                            <p class="font-serif text-5xl text-gold">
                                                {{ $maxDiscount }}% OFF
                                            </p>
                                            <a href="{{ route('products.index') }}"
                                                class="mt-6 inline-flex w-fit items-center rounded-full border border-gold px-5 py-2 text-sm text-gold transition hover:bg-gold hover:text-white">
                                                Shop Now →
                                            </a>
                                        </div>
                                    @endif

                                    </div>
                                </section>

                            {{-- Promo banner: full width, mobile only --}}
                            @if ($maxDiscount)
                                <section class="mx-auto max-w-7xl px-4 pt-6 lg:hidden">
                                    <div class="relative flex min-h-44 flex-col justify-center overflow-hidden rounded-xl bg-ink p-6" @if ($promoImage)
                                        style="background-image: url('{{ $promoImage }}'); background-size: cover; background-position: right center;"
                                    @endif>
                                        <p class="break-words font-serif text-base text-ivory">
                                            {{ $topDiscountName }} — Up to
                                        </p>
                                        <p class="font-serif text-4xl text-gold">
                                            {{ $maxDiscount }}% OFF
                                        </p>
                                        <a href="{{ route('products.index') }}"
                                            class="mt-4 inline-flex w-fit items-center rounded-full border border-gold px-5 py-2 text-sm text-gold transition hover:bg-gold hover:text-white">
                                            Shop Now →
                                        </a>
                                    </div>
                                </section>
                            @endif


                                {{-- New Arrivals --}}
                                <section class="mx-auto max-w-7xl px-4 pt-8 lg:pt-10">
                                    <div class="mb-4 flex items-center gap-4">
                                        <h2 class="text-2xl sm:text-3xl">New Arrivals</h2>
                                        <span class="hidden h-px flex-1 bg-gold/40 lg:block"></span>
                                        <a href="{{ route('products.index') }}" class="ml-auto text-sm font-medium text-gold-dark hover:underline">View All →</a>
                                    </div>
                                    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                                        @foreach ($newArrivals as $product)
                                            <x-product-card :product="$product" />
                                        @endforeach
                                    </div>
                                </section>

                                {{-- Newsletter: desktop only (design only, emails are NOT saved) --}}
                                <section class="mt-14 hidden bg-sand/60 lg:block">
                                    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-6">
                                        <div class="flex items-center gap-4">
                                            <svg class="h-9 w-9 shrink-0 text-ink" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6"/></svg>
                                            <div>
                                                <p class="font-serif text-lg text-ink">Subscribe to Our Newsletter</p>
                                                <p class="text-xs text-muted">Get the latest fashion trends and exclusive offers.</p>
                                            </div>
                                        </div>
                                        <form class="flex w-full max-w-xl"
                                              onsubmit="event.preventDefault(); this.reset(); document.getElementById('newsletter-msg').classList.remove('hidden');">
                                            <input type="email" required placeholder="Enter your email address"
                                                   class="min-w-0 flex-1 rounded-l-full border-0 bg-white px-5 py-3 text-sm focus:outline-none focus:ring-1 focus:ring-ink">
                                            <button type="submit" class="rounded-r-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-black/80">Subscribe</button>
                                        </form>
                                    </div>
                                    <p id="newsletter-msg" class="hidden pb-4 text-center text-xs text-gold-dark">Thank you! Newsletter signup is coming soon.</p>
                                </section>

                                <div class="h-10"></div>

@endsection