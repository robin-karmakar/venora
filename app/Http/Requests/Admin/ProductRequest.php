<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** Cleans the slug and turns "S, M, L" into a list before validation. */
    protected function prepareForValidation(): void
    {
        $source = trim((string) $this->input('slug')) !== '' ? $this->input('slug') : $this->input('name');

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'slug' => Str::slug((string) $source),
            'sizes' => $this->toList($this->input('sizes')),
            'colors' => $this->toList($this->input('colors')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('products', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'compare_price' => ['nullable', 'numeric', 'gt:price', 'max:99999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'sizes' => ['nullable', 'array', 'max:20'],
            'sizes.*' => ['string', 'max:20'],
            'colors' => ['nullable', 'array', 'max:20'],
            'colors.*' => ['string', 'max:30'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Please choose a category.',
            'slug.required' => 'Could not make a web address from this name. Please type a slug using English letters or numbers.',
            'slug.unique' => 'This slug is already used by another product.',
            'compare_price.gt' => 'The compare price must be higher than the price (it is shown crossed out).',
            'sizes.max' => 'Please add at most 20 sizes.',
            'colors.max' => 'Please add at most 20 colors.',
        ];
    }

    /** Data for saving. Checkboxes are read as true/false. */
    public function payload(): array
    {
        $data = $this->validated();

        $data['sizes'] = $data['sizes'] ?? null;
        $data['colors'] = $data['colors'] ?? null;
        $data['compare_price'] = $data['compare_price'] ?? null;
        $data['description'] = $data['description'] ?? null;
        $data['is_featured'] = $this->boolean('is_featured');
        $data['is_active'] = $this->boolean('is_active');

        return $data;
    }

    /** "S, M, L" (or an array after a failed submit) becomes a clean list; empty becomes null. */
    private function toList(mixed $value): ?array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        $items = array_values(array_unique(array_filter(
            array_map(fn($item) => trim((string) $item), $items),
            fn($item) => $item !== ''
        )));

        return $items === [] ? null : $items;
    }
}