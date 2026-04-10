<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SquareupCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'            => $this->uuid,
            'company_uuid'    => $this->company_uuid,
            'created_by_uuid' => $this->created_by_uuid,
            'account_uuid'    => $this->account_uuid,
            'customer_profile_uuid' => $this->customer_profile_uuid,
            'square_customer_id' => $this->square_customer_id,
            'card_id'         => $this->card_id,
            'last_4'          => $this->last_4,
            'card_brand'      => $this->card_brand,
            'exp_month'       => $this->exp_month,
            'exp_year'        => $this->exp_year,
            'cardholder_name' => $this->cardholder_name,
            'is_default'      => $this->is_default,
            'status'          => $this->status,
            'created_at'      => $this->created_at?->toIso8601String(),
        ];
    }
}
