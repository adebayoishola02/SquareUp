<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SquareupCustomerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'                  => $this->uuid,
            'company_uuid'          => $this->company_uuid,
            'created_by_uuid'       => $this->created_by_uuid,
            'status'                => $this->status,
            'account_uuid'          => $this->account_uuid,
            'first_name'            => $this->first_name,
            'last_name'             => $this->last_name,
            'full_name'             => trim($this->first_name . ' ' . $this->last_name),
            'company_name'          => $this->company_name,
            'nickname'              => $this->nickname,
            'email_address'         => $this->email_address,
            'phone_number'          => $this->phone_number,
            'square_reference_id'   => $this->square_reference_id,
            'square_customer_id'    => $this->square_customer_id,
            'note'                  => $this->note,
            'birthday'              => $this->birthday?->format('Y-m-d'),
            'address'               => $this->address,
            'status'                => $this->status,
            'created_at'            => $this->created_at?->toIso8601String(),
            'updated_at'            => $this->updated_at?->toIso8601String(),
        ];
    }
}
