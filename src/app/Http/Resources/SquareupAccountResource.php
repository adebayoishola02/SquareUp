<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SquareupAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid'            => $this->uuid,
            'company_uuid'         => $this->company_uuid,
            'created_by_uuid'       => $this->created_by_uuid,
            'status'          => $this->status,

            // Square specific fields
            'environment'     => $this->environment,
            'application_id'     => $this->application_id,
            'access_token'   => $this->access_token,
            'location_id'     => $this->location_id,
            'created_at'        => $this->created_at?->toIso8601String(),
        ];
    }
}
