<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SquareupPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'               => $this->uuid,
            'square_payment_id'  => $this->square_payment_id,
            'amount'             => $this->amount,
            'currency'           => $this->currency,
            'status'             => $this->status,
            'receipt_url'        => $this->receipt_url,
            'note'               => $this->note,
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
