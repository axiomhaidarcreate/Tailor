<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:150'],
            'email'             => ['required', 'email', 'unique:users,email'],
            'password'          => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'organization_name' => ['required', 'string', 'max:150'],
            'currency'          => ['nullable', 'in:YER,SAR,USD'],
            'locale'            => ['nullable', 'in:ar,en'],
            'phone'             => ['nullable', 'string', 'max:20'],
        ];
    }
}
