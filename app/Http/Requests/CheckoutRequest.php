<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => trim((string) $this->input('customer_name')),
            'phone' => trim((string) $this->input('phone')),
            'address' => trim((string) $this->input('address')),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:25', $this->phoneRule()],
            'address' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Please enter your full name.',
            'address.required' => 'Please enter your delivery address.',
            'address.min' => 'Please enter a complete delivery address (house, road, area, city).',
        ];
    }

    /**
     * Only the fields the customer may decide. Money, status and payment
     * method are never read from the browser.
     *
     * @return array{customer_name:string, phone:string, address:string}
     */
    public function details(): array
    {
        $data = $this->validated();

        return [
            'customer_name' => $data['customer_name'],
            'phone' => self::normalizePhone($data['phone']),
            'address' => $data['address'],
        ];
    }

    /** Removes spaces and dashes: "+880 1700-000000" becomes "+8801700000000". */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/[\s\-]/', '', $phone);
    }

    /** International format: optional "+", then 7 to 15 digits (spaces and dashes allowed in between). */
    private function phoneRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (!preg_match('/^\+?[0-9]{7,15}$/', self::normalizePhone((string) $value))) {
                $fail('Enter a valid phone number, for example +8801700000000 or 01700000000.');
            }
        };
    }
}