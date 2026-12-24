<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** "cancelled" is deliberately missing: cancelling goes through its own button (it restores stock). */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['confirmed', 'shipped', 'delivered'])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'This status cannot be set here. Use the Cancel button to cancel an order.',
        ];
    }
}