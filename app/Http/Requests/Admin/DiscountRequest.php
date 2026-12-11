<?php

namespace App\Http\Requests\Admin;

use App\Models\Discount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(Discount::TYPES)],
            'category_id' => ['nullable', 'required_if:type,' . Discount::TYPE_CATEGORY, 'exists:categories,id'],
            'product_id' => ['nullable', 'required_if:type,' . Discount::TYPE_PRODUCT, 'exists:products,id'],
            'percent' => ['required', 'integer', 'min:' . Discount::MIN_PERCENT, 'max:' . Discount::MAX_PERCENT],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required_if' => 'Please choose a category.',
            'product_id.required_if' => 'Please choose a product.',
            'percent.min' => 'The discount must be at least ' . Discount::MIN_PERCENT . '%.',
            'percent.max' => 'The discount cannot be more than ' . Discount::MAX_PERCENT . '%.',
            'ends_at.after' => 'The end date must be after the start date.',
        ];
    }
}