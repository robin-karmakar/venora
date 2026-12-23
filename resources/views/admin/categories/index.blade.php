@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-3xl">Categories</h1>
        <x-button :href="route('admin.categories.create')">+ New Category</x-button>
    </div>

    <div class="mt-6 overflow-x-auto border border-sand bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sand bg-sand/40 text-xs uppercase tracking-wider text-muted">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Products</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3 font-medium text-ink">{{ $category->name }}</td>
                        <td class="px-4 py-3 text-muted">{{ $category->slug }}</td>
                        <td class="px-4 py-3">{{ $category->products_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('admin.categories.edit', $category) }}"
                                    class="text-ink hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                    onsubmit="return confirm('Delete this category? Discounts that target this category will be deleted too.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-700 hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-12 text-center text-muted">No categories yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $categories->links() }}</div>
@endsection