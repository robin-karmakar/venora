@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Product' : 'New Product')

@section('content')
    @php
        $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none';
        $list = fn($key) => is_array(old($key)) ? implode(', ', old($key)) : (old($key) ?? implode(', ', $product->{$key} ?? []));
        $isActive = old() ? (bool) old('is_active') : ($product->exists ? $product->is_active : true);
        $isFeatured = old() ? (bool) old('is_featured') : (bool) $product->is_featured;
    @endphp

    <h1 class="text-3xl">{{ $product->exists ? 'Edit Product' : 'New Product' }}</h1>

    <form method="POST"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        class="mt-6 max-w-2xl space-y-5 border border-sand bg-white p-6">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm">Name</label>
            <input id="name" name="name" value="{{ old('name', $product->name) }}" required class="{{ $input }}">
            @error('name')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="mb-1 block text-sm">Slug (optional)</label>
            <input id="slug" name="slug" value="{{ old('slug', $product->slug) }}" class="{{ $input }}">
            <p class="mt-1 text-xs text-muted">Used in the product web address. Leave empty to make it from the name.
                @if ($product->exists) Changing it changes the product link. @endif
            </p>
            @error('slug')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="category_id" class="mb-1 block text-sm">Category</label>
            <select id="category_id" name="category_id" required class="{{ $input }}">
                <option value="">Choose...</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm">Description</label>
            <textarea id="description" name="description" rows="4"
                class="{{ $input }}">{{ old('description', $product->description) }}</textarea>
            @error('description')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <label for="price" class="mb-1 block text-sm">Price ({{ \App\Support\Money::symbol() }})</label>
                <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}"
                    required class="{{ $input }}">
                @error('price')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="compare_price" class="mb-1 block text-sm">Compare price (optional)</label>
                <input id="compare_price" type="number" step="0.01" min="0" name="compare_price"
                    value="{{ old('compare_price', $product->compare_price) }}" class="{{ $input }}">
                @error('compare_price')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="stock" class="mb-1 block text-sm">Stock</label>
                <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $product->stock ?? 0) }}"
                    required class="{{ $input }}">
                @error('stock')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="-mt-2 text-xs text-muted">Compare price is only the crossed-out "was" price. Discounts are managed in the
            Discounts page and apply to the price.</p>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="sizes" class="mb-1 block text-sm">Sizes (comma separated)</label>
                <input id="sizes" name="sizes" value="{{ $list('sizes') }}" placeholder="S, M, L, XL" class="{{ $input }}">
                @error('sizes')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                @error('sizes.*')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="colors" class="mb-1 block text-sm">Colors (comma separated)</label>
                <input id="colors" name="colors" value="{{ $list('colors') }}" placeholder="Black, White, Beige"
                    class="{{ $input }}">
                @error('colors')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                @error('colors.*')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="-mt-2 text-xs text-muted">Leave empty if the product has no sizes or colors. Stock is shared by all sizes
            and colors of this product.</p>

        <div class="space-y-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="accent-ink"
                    @checked($isActive)> Active (visible in the shop)</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" class="accent-ink"
                    @checked($isFeatured)> Featured on the homepage</label>
        </div>

        <p class="text-xs text-muted">Product images can be added in the next step (4C).</p>

        <div class="flex items-center gap-3 pt-2">
            <x-button type="submit">{{ $product->exists ? 'Save Changes' : 'Create Product' }}</x-button>
            <a href="{{ route('admin.products.index') }}" class="text-sm text-muted hover:text-ink">Cancel</a>
        </div>
    </form>
@endsection