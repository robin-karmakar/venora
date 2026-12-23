@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-3xl">Products</h1>
        <x-button :href="route('admin.products.create')">+ New Product</x-button>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap gap-3 text-sm">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or slug"
            class="min-w-48 flex-1 border border-sand bg-white px-4 py-2 focus:border-ink focus:outline-none">
        <select name="category" class="border border-sand bg-white px-3 py-2">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                    {{ $category->name }}</option>
            @endforeach
        </select>
        <select name="status" class="border border-sand bg-white px-3 py-2">
            <option value="">All</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            <option value="low" @selected(request('status') === 'low')>Low stock (5 or less)</option>
        </select>
        <x-button type="submit" variant="outline" class="py-2">Filter</x-button>
    </form>

    <div class="mt-6 overflow-x-auto border border-sand bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sand bg-sand/40 text-xs uppercase tracking-wider text-muted">
                <tr>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Stock</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse ($products as $product)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="h-12 w-10 shrink-0 overflow-hidden bg-sand">
                                    @if ($product->primary_image_url)
                                        <img src="{{ $product->primary_image_url }}" alt="" class="h-full w-full object-cover">
                                    @endif
                                </div>
                                <div>
                                    <p class="font-medium text-ink">{{ $product->name }}</p>
                                    <p class="text-xs text-muted">{{ $product->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ $product->category?->name }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($product->price) }}</td>
                        <td class="px-4 py-3 {{ $product->stock <= 5 ? 'font-semibold text-red-700' : '' }}">
                            {{ $product->stock }}</td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2 py-1 text-xs font-medium {{ $product->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            @if ($product->is_featured)
                                <span class="ml-1 rounded-full bg-sand px-2 py-1 text-xs text-gold-dark">Featured</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                        class="text-gold-dark hover:underline">{{ $product->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-ink hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                    onsubmit="return confirm('Delete this product and its images? Deactivating is safer.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-700 hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted">No products found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $products->links() }}</div>
@endsection