<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** Empty slug is built from the name. A slug typed by the admin is cleaned the same way. */
    protected function prepareForValidation(): void
    {
        $source = trim((string) $this->input('slug')) !== '' ? $this->input('slug') : $this->input('name');

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'slug' => Str::slug((string) $source),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($id)],
            'slug' => ['required', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A category with this name already exists.',
            'slug.required' => 'Could not make a web address from this name. Please type a slug using English letters or numbers.',
            'slug.unique' => 'This slug is already used by another category.',
        ];
    }
}