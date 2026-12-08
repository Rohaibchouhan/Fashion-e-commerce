<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'company' => $this->company,
            'street' => $this->street,
            'apartment' => $this->apartment,
            'city' => $this->city,
            'state' => $this->state,
            'zipCode' => $this->zip_code,
            'country' => $this->country,
            'phone' => $this->phone,
            'isDefaultShipping' => (bool) $this->is_default_shipping,
            'isDefaultBilling' => (bool) $this->is_default_billing,
        ];
    }
}
