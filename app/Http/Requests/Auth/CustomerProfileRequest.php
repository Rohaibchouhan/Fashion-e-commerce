<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class CustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email') && is_string($this->input('email'))) {
            $this->merge([
                'email' => strtolower(trim($this->input('email'))),
            ]);
        }

        if ($this->has('preferred_currency') && is_string($this->input('preferred_currency'))) {
            $this->merge([
                'preferred_currency' => strtoupper(trim($this->input('preferred_currency'))),
            ]);
        }
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => 'nullable|string|max:150',
            'first_name' => 'prohibited',
            'last_name' => 'prohibited',
            'email' => "nullable|string|email|max:255|unique:users,email,{$userId}",
            'phone' => 'nullable|string|max:30|regex:/^[0-9+\-\(\)\s\.]+$/',
            'avatar' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|string|in:men,women,unspecified',
            'preferred_currency' => 'nullable|string|size:3',
            'marketing_opt_in' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.prohibited' => 'Updating first_name directly is not supported; please update name instead.',
            'last_name.prohibited' => 'Updating last_name directly is not supported; please update name instead.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already in use by another account.',
            'phone.regex' => 'Please provide a valid phone number.',
        ];
    }
}
