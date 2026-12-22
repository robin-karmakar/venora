@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8">

        {{-- Breadcrumb --}}
        <nav class="mb-6 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Home</a> /
            <a href="{{ route('products.index') }}" class="hover:text-ink">Shop</a> /
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}"
                class="hover:text-ink">{{ $product->category->name }}</a> /
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-10 lg:grid-cols-2">

            {{-- Gallery --}}
            <div class="flex flex-col-reverse gap-4 sm:flex-row">
                <div class="flex gap-3 sm:flex-col">
                    @foreach ($product->images as $image)
                        <button type="button" data-thumb="{{ asset('storage/' . $image->path) }}"
                            class="aspect-[4/5] w-16 overflow-hidden border bg-sand sm:w-20 {{ $loop->first ? 'border-ink' : 'border-transparent' }}">
                            <img src="{{ asset('storage/' . $image->path) }}" alt="" class="h-full w-full object-cover">
                        </button>
                    @endforeach
                </div>
                <div class="aspect-[4/5] flex-1 overflow-hidden bg-sand">
                    @if ($product->primary_image_url)
                        <img id="main-image" src="{{ $product->primary_image_url }}" alt="{{ $product->name }}"
                            class="h-full w-full object-cover">
                    @endif
                </div>
            </div>

            {{-- Info --}}
            <div>
                <h1 class="text-3xl sm:text-4xl">{{ $product->name }}</h1>

                <p class="mt-4 flex items-center gap-3">
                    <span class="text-2xl font-semibold text-ink">{{ \App\Support\Money::bdt($product->final_price) }}</span>
                    @if ($product->has_discount)
                        <span class="text-muted line-through">{{ \App\Support\Money::bdt($product->reference_price) }}</span>
                        <span class="bg-sand px-2 py-1 text-xs font-medium text-gold-dark">{{ $product->discount_percent }}% OFF</span>
                    @endif
                </p>

                <p class="mt-5 text-sm leading-relaxed">{{ \Illuminate\Support\Str::limit($product->description, 160) }}</p>

                <form id="add-to-cart-form" method="POST" action="{{ route('cart.store') }}" class="mt-8 space-y-6">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    @if ($product->sizes)
                        <div>
                            <p class="mb-2 text-sm font-medium text-ink">Size</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($product->sizes as $size)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="size" value="{{ $size }}" class="peer sr-only"
                                            @checked($loop->first)>
                                        <span
                                            class="block min-w-12 border border-sand bg-white px-4 py-2 text-center text-sm transition peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white">{{ $size }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($product->colors)
                        <div>
                            <p class="mb-2 text-sm font-medium text-ink">Color</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($product->colors as $color)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="color" value="{{ $color }}" class="peer sr-only"
                                            @checked($loop->first)>
                                        <span
                                            class="block border border-sand bg-white px-4 py-2 text-sm transition peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white">{{ $color }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Stock message --}}
                    @if ($product->stock <= 0)
                        <p class="text-sm font-medium text-red-700">Out of stock. This item is currently unavailable.</p>
                    @elseif ($product->stock <= 5)
                        <p class="text-sm font-medium text-gold-dark">Only {{ $product->stock }} left in stock</p>
                    @else
                        <p class="text-sm text-muted">In stock</p>
                    @endif

                    <div class="flex gap-3">
                        <div class="flex items-center border border-sand bg-white">
                            <button type="button" id="qty-minus" class="px-4 py-3" aria-label="Decrease quantity">−</button>
                            <input id="quantity" name="quantity" type="number" value="1" min="1"
                                max="{{ max($product->stock, 1) }}" readonly
                                class="w-12 border-0 bg-transparent text-center text-sm focus:outline-none">
                            <button type="button" id="qty-plus" class="px-4 py-3" aria-label="Increase quantity">+</button>
                        </div>
                        <x-button type="submit" class="flex-1" :disabled="$product->stock <= 0">Add to Cart</x-button>
                    </div>
                </form>

                {{-- Tabs --}}
                <div class="mt-10">
                    <div class="flex gap-6 border-b border-sand text-sm">
                        <button type="button" data-tab-btn="desc"
                            class="-mb-px border-b-2 border-ink pb-3 text-ink">Description</button>
                        <button type="button" data-tab-btn="ship"
                            class="-mb-px border-b-2 border-transparent pb-3 text-muted">Shipping Info</button>
                    </div>
                    <div data-tab-panel="desc" class="pt-5 text-sm leading-relaxed">{{ $product->description }}</div>
                    <div data-tab-panel="ship" class="hidden pt-5 text-sm leading-relaxed">
                        @if ($freeShippingMin) Free shipping on orders over {{ $freeShippingMin }}. @endif
                        Delivery within 2–5 working days. Cash on Delivery available.
                        @if ((int) ($store['return_days'] ?? 0) > 0)
                            Easy returns within {{ (int) $store['return_days'] }} {{ Str::plural('day', (int) $store['return_days']) }}.
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Related products --}}
        @if ($related->isNotEmpty())
            <section class="pt-16">
                <h2 class="mb-6 text-3xl">You May Also Like</h2>
                <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection