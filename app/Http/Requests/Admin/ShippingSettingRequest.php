<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ShippingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'shipping_charge' => ['required', 'numeric', 'min:0', 'max:100000'],
            'free_shipping_min_amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'free_shipping_enabled' => ['nullable', 'boolean'],
        ];
    }
}