
@extends('layouts.admin')

@section('title', $discount->exists ? 'Edit Discount' : 'New Discount')

@section('content')
    @php
        $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none';

        $type = old('type', $discount->type ?? 'store');

        $isActive = old('is_active') !== null
            ? (bool) old('is_active')
            : ($discount->exists ? $discount->is_active : true);

        $showNameOnCards = old('show_name_on_cards') !== null
            ? (bool) old('show_name_on_cards')
            : ($discount->exists ? $discount->show_name_on_cards : true);

        // old() holds UTC text after a failed submit, so convert it back to local for the inputs
        $startsValue = old('starts_at') !== null
            ? (\Carbon\Carbon::hasFormat(old('starts_at'), 'Y-m-d H:i:s')
                ? \App\Support\LocalTime::forInput(old('starts_at'))
                : '')
            : \App\Support\LocalTime::forInput($discount->starts_at);

        $endsValue = old('ends_at') !== null
            ? (\Carbon\Carbon::hasFormat(old('ends_at'), 'Y-m-d H:i:s')
                ? \App\Support\LocalTime::forInput(old('ends_at'))
                : '')
            : \App\Support\LocalTime::forInput($discount->ends_at);
    @endphp

    <h1 class="text-3xl">{{ $discount->exists ? 'Edit Discount' : 'New Discount' }}</h1>

    <form method="POST"
        action="{{ $discount->exists ? route('admin.discounts.update', $discount) : route('admin.discounts.store') }}"
        class="mt-6 max-w-2xl space-y-5 border border-sand bg-white p-6">
        @csrf
        @if ($discount->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1 block text-sm">Name</label>
            <input id="name" name="name" value="{{ old('name', $discount->name) }}" required class="{{ $input }}">
            @error('name')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="type" class="mb-1 block text-sm">Applies to</label>
            <select id="type" name="type" class="{{ $input }}">
                <option value="store" @selected($type === 'store')>Whole store</option>
                <option value="category" @selected($type === 'category')>A category</option>
                <option value="product" @selected($type === 'product')>A single product</option>
            </select>
            @error('type')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div id="category-box" class="{{ $type === 'category' ? '' : 'hidden' }}">
            <label for="category_id" class="mb-1 block text-sm">Category</label>
            <select id="category_id" name="category_id" class="{{ $input }}">
                <option value="">Choose...</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('category_id', $discount->category_id) === $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div id="product-box" class="{{ $type === 'product' ? '' : 'hidden' }}">
            <label for="product_id" class="mb-1 block text-sm">Product</label>
            <select id="product_id" name="product_id" class="{{ $input }}">
                <option value="">Choose...</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected((int) old('product_id', $discount->product_id) === $product->id)>
                        {{ $product->name }}
                    </option>
                @endforeach
            </select>
            @error('product_id')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="percent" class="mb-1 block text-sm">
                Discount percent (1 to {{ \App\Models\Discount::MAX_PERCENT }})
            </label>
            <input id="percent" type="number" name="percent" min="1" max="{{ \App\Models\Discount::MAX_PERCENT }}"
                value="{{ old('percent', $discount->percent) }}" required class="{{ $input }}">
            <p class="mt-1 text-xs text-muted">100% makes the product free.</p>
            @error('percent')
                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="starts_at" class="mb-1 block text-sm">Start (optional)</label>
                <input id="starts_at" type="datetime-local" name="starts_at"
                    value="{{ $startsValue }}" class="{{ $input }}">
                @error('starts_at')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="ends_at" class="mb-1 block text-sm">End (optional)</label>
                <input id="ends_at" type="datetime-local" name="ends_at"
                    value="{{ $endsValue }}" class="{{ $input }}">
                @error('ends_at')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <p class="-mt-2 text-xs text-muted">
            Times are in {{ \App\Support\LocalTime::zone() }} time. Empty means no limit.
        </p>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" class="accent-ink" @checked($isActive)>
            Active
        </label>

        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="show_name_on_cards" value="1" class="mt-0.5 accent-ink" @checked($showNameOnCards)>
            <span>
                Show Discount Name on Product Cards
                <span class="block text-xs text-muted">
                    Off: cards show a generic "Sale" badge. The name stays saved either way.
                </span>
            </span>
        </label>

        <div class="flex items-center gap-3 pt-2">
            <x-button type="submit">{{ $discount->exists ? 'Save Changes' : 'Create Discount' }}</x-button>
            <a href="{{ route('admin.discounts.index') }}" class="text-sm text-muted hover:text-ink">Cancel</a>
        </div>
    </form>

    <script>
        // Show the category or product box depending on the chosen type
        const typeSelect = document.getElementById('type');

        function toggleTargets() {
            document.getElementById('category-box').classList.toggle('hidden', typeSelect.value !== 'category');
            document.getElementById('product-box').classList.toggle('hidden', typeSelect.value !== 'product');
        }

        typeSelect.addEventListener('change', toggleTargets);
    </script>
@endsection
