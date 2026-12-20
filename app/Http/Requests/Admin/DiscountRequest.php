<?php

namespace App\Http\Requests\Admin;

use App\Models\Discount;
use App\Support\LocalTime;
use Closure;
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
            'category_id' => [
                'nullable',
                'required_if:type,' . Discount::TYPE_CATEGORY,
                'exists:categories,id',
            ],
            'product_id' => [
                'nullable',
                'required_if:type,' . Discount::TYPE_PRODUCT,
                'exists:products,id',
            ],
            'percent' => [
                'required',
                'integer',
                'min:' . Discount::MIN_PERCENT,
                'max:' . Discount::MAX_PERCENT,
            ],
            'starts_at' => ['nullable', $this->validLocalTime()],
            'ends_at' => [
                'nullable',
                $this->validLocalTime(),
                function (string $attribute, mixed $value, Closure $fail) {
                    $start = LocalTime::fromInput($this->input('starts_at'));
                    $end = LocalTime::fromInput($value);

                    if ($start && $end && $end->lte($start)) {
                        $fail('The end date must be after the start date.');
                    }
                },
            ],
            'show_name_on_cards' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required_if' => 'Please choose a category.',
            'product_id.required_if' => 'Please choose a product.',
            'percent.min' => 'The discount must be at least ' . Discount::MIN_PERCENT . '%.',
            'percent.max' => 'The discount cannot be more than ' . Discount::MAX_PERCENT . '%.',
        ];
    }

    /** Validated data with times converted from local (typed) to UTC (database). */
    public function payload(): array
    {
        $data = $this->validated();

        $data['starts_at'] = LocalTime::fromInput($data['starts_at'] ?? null);
        $data['ends_at'] = LocalTime::fromInput($data['ends_at'] ?? null);
        $data['is_active'] = $this->boolean('is_active');
        $data['show_name_on_cards'] = $this->boolean('show_name_on_cards');

        return $data;
    }

    private function validLocalTime(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (LocalTime::fromInput((string) $value) === null) {
                $fail('Please enter a valid date and time.');
            }
        };
    }
}
