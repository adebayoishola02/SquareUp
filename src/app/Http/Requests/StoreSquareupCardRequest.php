<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSquareupCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'          => 'required|string',
            'customer_profile_uuid' => 'required|string',
            'card_token'            => 'required|string',
            'cardholder_name'       => 'nullable|string|max:255',
            'is_default'            => 'boolean',
        ];
    }
}
