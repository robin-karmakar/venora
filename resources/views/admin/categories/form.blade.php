@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Category' : 'New Category')

@section('content')
    @php $input = 'w-full border border-sand bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none'; @endphp

    <h1 class="text-3xl">{{ $category->exists ? 'Edit Category' : 'New Category' }}</h1>

    <form method="POST"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        class="mt-6 max-w-xl space-y-5 border border-sand bg-white p-6">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm">Name</label>
            <input id="name" name="name" value="{{ old('name', $category->name) }}" required class="{{ $input }}">
            @error('name')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="mb-1 block text-sm">Slug (optional)</label>
            <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" class="{{ $input }}">
            <p class="mt-1 text-xs text-muted">Used in the web address and for the homepage image file
                (public/images/slug.png). Leave empty to make it from the name.</p>
            @error('slug')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror

            @if ($category->exists)
                <div id="slug-warning"
                    class="mt-3 hidden border border-yellow-300 bg-yellow-50 px-3 py-2 text-xs text-yellow-900">
                    <strong>Slug change:</strong> the homepage image name changes too. Rename
                    <code>public/images/{{ $category->slug }}.png</code> to
                    <code>public/images/<span id="slug-new">{{ $category->slug }}</span>.png</code>,
                    otherwise the category image will disappear. Old links using the previous slug will stop working.
                </div>
                <div id="slug-empty-note" class="mt-3 hidden border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800">
                    A slug cannot be made from this name. Please type a slug using English letters or numbers.
                </div>
            @endif
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm">Description (optional)</label>
            <textarea id="description" name="description" rows="3"
                class="{{ $input }}">{{ old('description', $category->description) }}</textarea>
            @error('description')
            <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-3 pt-2">
            <x-button type="submit">{{ $category->exists ? 'Save Changes' : 'Create Category' }}</x-button>
            <a href="{{ route('admin.categories.index') }}" class="text-sm text-muted hover:text-ink">Cancel</a>
        </div>
    </form>

    @if ($category->exists)
        <script>
            // Mirrors the server: a typed slug is cleaned; an empty slug is made from the name.
            (function () {
                const original = @json($category->slug);
                const nameInput = document.getElementById('name');
                const slugInput = document.getElementById('slug');
                const warning = document.getElementById('slug-warning');
                const emptyNote = document.getElementById('slug-empty-note');
                const newLabel = document.getElementById('slug-new');

                function slugify(text) {
                    return text
                        .normalize('NFKD')
                        .replace(/[\u0300-\u036f]/g, '')   // drop accents
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-')       // anything else becomes a dash
                        .replace(/^-+|-+$/g, '');          // trim dashes
                }

                function check() {
                    const typed = slugInput.value.trim();
                    const effective = slugify(typed !== '' ? typed : nameInput.value);

                    // Nothing usable: the server would reject it, so show a note instead of the warning
                    if (effective === '') {
                        warning.classList.add('hidden');
                        emptyNote.classList.remove('hidden');
                        return;
                    }

                    emptyNote.classList.add('hidden');
                    newLabel.textContent = effective;
                    warning.classList.toggle('hidden', effective === original);
                }

                nameInput.addEventListener('input', check);
                slugInput.addEventListener('input', check);
                check();
            })();
        </script>
    @endif
@endsection