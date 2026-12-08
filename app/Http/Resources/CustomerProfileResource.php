<?php

namespace App\Http\Resources;

use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $dob = $this->date_of_birth;
        if ($dob instanceof DateTimeInterface) {
            $formattedDob = $dob->format('Y-m-d');
        } elseif (is_string($dob) && trim($dob) !== '') {
            $formattedDob = trim($dob);
        } else {
            $formattedDob = null;
        }

        return [
            'dateOfBirth' => $formattedDob,
            'gender' => $this->gender ?? 'unspecified',
            'preferredCurrency' => $this->preferred_currency ?? 'USD',
            'marketingOptIn' => (bool) ($this->marketing_opt_in ?? false),
        ];
    }
}
