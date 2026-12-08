<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class CustomerAddressUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'sometimes|required|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',
            'company' => 'nullable|string|max:100',
            'street' => 'sometimes|required|string|max:255',
            'apartment' => 'nullable|string|max:100',
            'city' => 'sometimes|required|string|max:100',
            'state' => 'sometimes|required|string|max:100',
            'zip_code' => 'sometimes|required|string|max:20',
            'country' => 'sometimes|required|string|max:100',
            'phone' => 'nullable|string|max:30|regex:/^[0-9+\-\(\)\s\.]+$/',
            'is_default' => 'prohibited',
            'user_id' => 'prohibited',
            'type' => 'prohibited',
            'id' => 'prohibited',
            'is_default_shipping' => 'sometimes|boolean',
            'is_default_billing' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required for delivery.',
            'last_name.required' => 'Last name is required for delivery.',
            'street.required' => 'Street address is required.',
            'city.required' => 'City is required.',
            'state.required' => 'State or province is required.',
            'zip_code.required' => 'Postal or ZIP code is required.',
            'country.required' => 'Country is required.',
            'phone.regex' => 'Please enter a valid phone number.',
            'is_default.prohibited' => 'Use is_default_shipping or is_default_billing instead of is_default.',
            'user_id.prohibited' => 'Address ownership cannot be specified by client input.',
            'type.prohibited' => 'Address type cannot be modified directly.',
            'id.prohibited' => 'Address ID cannot be specified by client input.',
        ];
    }
}
