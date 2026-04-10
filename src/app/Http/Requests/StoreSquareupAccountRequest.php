<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSquareupAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'application_id'  => ['required', 'string'],
            'access_token'    => ['required', 'string'],
            'location_id'     => ['required', 'string'],
            'environment'     => ['nullable', 'string'],
        ];
    }
}
