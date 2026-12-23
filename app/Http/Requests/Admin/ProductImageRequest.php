<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048', // KB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'images.required' => 'Please choose at least one image.',
            'images.max' => 'You can upload at most 10 images at a time.',
            'images.*.mimes' => 'Only JPG, PNG and WEBP images are allowed.',
            'images.*.mimetypes' => 'Only JPG, PNG and WEBP images are allowed.',
            'images.*.max' => 'Each image must be 2 MB or smaller.',
            'images.*.file' => 'One of the files could not be uploaded.',
        ];
    }
}