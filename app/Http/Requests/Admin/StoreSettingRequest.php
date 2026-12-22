<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'store_tagline' => ['nullable', 'string', 'max:255'],

            'store_phone' => ['nullable', 'regex:/^\+?[0-9][0-9\s\-]{5,19}$/'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:255'],

            // Only https links are accepted (blocks "javascript:" and plain http)
            'social_facebook' => ['nullable', 'url:https', 'max:255'],
            'social_instagram' => ['nullable', 'url:https', 'max:255'],
            'social_youtube' => ['nullable', 'url:https', 'max:255'],
            'social_whatsapp' => ['nullable', 'max:255', $this->whatsappRule()],

            'return_days' => ['required', 'integer', 'min:0', 'max:365'],
            'currency_symbol' => ['required', 'string', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'store_name.required' => 'Please enter the store name.',
            'store_phone.regex' => 'Enter a valid phone number (digits, spaces and dashes; may start with +).',
            'social_facebook.url' => 'Enter a full link that starts with https://',
            'social_instagram.url' => 'Enter a full link that starts with https://',
            'social_youtube.url' => 'Enter a full link that starts with https://',
            'return_days.min' => 'Return days cannot be negative.',
            'return_days.max' => 'Return days cannot be more than 365.',
            'currency_symbol.required' => 'Please enter a currency symbol, for example ৳',
            'currency_symbol.max' => 'The currency symbol can have at most 5 characters.',
        ];
    }

    /** WhatsApp accepts either a phone number or an https://wa.me/<number> link. */
    private function whatsappRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $value = trim((string) $value);

            $isNumber = (bool) preg_match('/^\+?[0-9][0-9\s\-]{6,19}$/', $value);

            $isWaLink = false;
            if (preg_match('#^https://#i', $value) && filter_var($value, FILTER_VALIDATE_URL)) {
                $parts = parse_url($value);

                $isWaLink = strtolower($parts['host'] ?? '') === 'wa.me'
                    && !isset($parts['port'], $parts['user'], $parts['pass'])
                    && preg_match('#^/\+?[0-9]{7,15}/?$#', $parts['path'] ?? '') === 1;
            }

            if (!$isNumber && !$isWaLink) {
                $fail('Enter a phone number (like +8801700000000) or a https://wa.me/<number> link.');
            }
        };
    }
}