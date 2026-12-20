@props(['product'])

<article class="group flex flex-col border border-sand bg-white">
    <a href="{{ route('products.show', $product) }}" class="relative block aspect-[4/5] overflow-hidden bg-sand/60">
        @if ($product->primary_image_url)
            <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" loading="lazy"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @endif

        @if ($product->stock <= 0)
            <span
                class="absolute left-2 top-2 rounded-full bg-ink px-3 py-1 text-xs font-medium text-white sm:left-3 sm:top-3">
                Sold out
            </span>
        @elseif ($product->badge_label)
            <span title="{{ $product->badge_label }}"
                class="absolute left-2 top-2 max-w-[75%] truncate rounded-full bg-gold px-3 py-1 text-xs font-medium text-white sm:left-3 sm:top-3">{{ $product->badge_label }}</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-3 sm:p-4">
        <h3 class="font-sans text-sm font-medium text-ink">
            <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
        </h3>

        <p class="mt-1 text-sm">
            <span class="font-semibold text-ink">
                {{ \App\Support\Money::bdt($product->final_price) }}
            </span>

            @if ($product->has_discount)
                <span class="ml-1 text-muted line-through">
                    {{ \App\Support\Money::bdt($product->reference_price) }}
                </span>
            @endif
        </p>

        <div class="mt-auto pt-3 sm:pt-4">
            @if ($product->stock <= 0)
                <x-button class="w-full rounded-full px-3 py-2 text-xs sm:text-sm" disabled>
                    Sold out
                </x-button>
            @else
                <x-button :href="route('products.show', $product)" class="w-full rounded-full px-3 py-2 text-xs sm:text-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 8h12l1 12H5L6 8zM9 8V6a3 3 0 016 0v2" />
                    </svg>
                    Add to Cart
                </x-button>
            @endif
        </div>
    </div>
</article>