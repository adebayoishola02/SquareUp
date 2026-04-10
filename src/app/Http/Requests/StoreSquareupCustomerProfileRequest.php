<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSquareupCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'      => 'required',
            'first_name'        => 'required|string|max:300',
            'last_name'         => 'required|string|max:300',
            'reference_id'      => 'required|string|max:254',
            'company_name'      => 'nullable|string|max:500',
            'nickname'          => 'nullable|string|max:100',
            'email_address'     => 'nullable|email|max:254',
            'phone_number'      => 'nullable|string|max:16',
            'note'              => 'nullable|string',
            'birthday'          => 'nullable|date_format:Y-m-d',
            'address'           => 'nullable|array',
        ];
    }
}
