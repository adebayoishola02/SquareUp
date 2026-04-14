<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessSquareupPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'          => 'required', //|uuid|exists:squareup_accounts,uuid
            'customer_profile_uuid' => 'nullable|string|required_without:payment_method_id',

            // For Card on File (saved card)
            'card_uuid'              => 'nullable|string|required_without:nonce',

            // For Straight / One-time charge (new card via frontend SDK)
            'nonce'                 => 'nullable|string|required_without:card_uuid',

            'amount'                => 'required|numeric|min:0.01',
            'currency'              => 'required|string|size:3', // e.g. USD, etc.
            'note'                  => 'nullable|string|max:500',
            'idempotency_key'       => 'nullable|string',
        ];
    }
}
