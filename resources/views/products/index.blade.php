@extends('layouts.app')

@section('title', $activeCategory?->name ?? 'Shop')

@section('content')

    <section class="border-b border-sand bg-sand/50">
        <div class="mx-auto max-w-7xl px-4 py-10">
            <p class="mb-2 text-xs text-muted"><a href="{{ route('home') }}" class="hover:text-ink">Home</a> / Shop</p>
            <h1 class="text-4xl">{{ $activeCategory?->name ?? 'Shop Our Collection' }}</h1>
            <p class="mt-2 text-sm text-muted">
                @if ($search !== '')
                    Results for "{{ $search }}"
                @else
                    Find your perfect style
                @endif
            </p>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 pt-10 lg:grid-cols-[220px_1fr]">

        {{-- Sidebar filters --}}
        <aside>
            <h2 class="mb-4 font-sans text-sm font-semibold uppercase tracking-wider text-ink">Category</h2>
            <ul class="flex flex-wrap gap-2 text-sm lg:block lg:space-y-2">
                <li>
                    <a href="{{ route('products.index', array_filter(['q' => $search, 'sort' => $sort])) }}"
                        class="{{ !$activeCategory ? 'font-semibold text-ink' : 'text-muted hover:text-ink' }}">All</a>
                </li>
                @foreach ($categories as $cat)
                    <li>
                        <a href="{{ route('products.index', array_filter(['category' => $cat->slug, 'q' => $search, 'sort' => $sort])) }}"
                            class="{{ $activeCategory?->id === $cat->id ? 'font-semibold text-ink' : 'text-muted hover:text-ink' }}">
                            {{ $cat->name }} ({{ $cat->products_count }})
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>

        {{-- Products --}}
        <div>
            <form method="GET" action="{{ route('products.index') }}"
                class="mb-6 flex flex-wrap items-center justify-between gap-3">
                @if ($search !== '') <input type="hidden" name="q" value="{{ $search }}"> @endif
                @if ($activeCategory) <input type="hidden" name="category" value="{{ $activeCategory->slug }}"> @endif

                <p class="text-sm text-muted">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>

                <label class="flex items-center gap-2 text-sm">
                    Sort by:
                    <select name="sort" onchange="this.form.submit()"
                        class="border border-sand bg-white px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <option value="newest" @selected($sort === 'newest')>Newest First</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                        <option value="name_asc" @selected($sort === 'name_asc')>Name: A to Z</option>
                    </select>
                </label>
            </form>

            @if ($products->isEmpty())
                <div class="border border-sand bg-white px-6 py-16 text-center">
                    <h2 class="text-2xl">No products found</h2>
                    <p class="mt-2 text-sm text-muted">Try a different search or category.</p>
                    <x-button :href="route('products.index')" variant="outline" class="mt-6">View all products</x-button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>

@endsection