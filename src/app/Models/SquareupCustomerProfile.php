<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SquareupCustomerProfile extends Model
{
    /** @use HasFactory<\Database\Factories\SquareupCustomerProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'first_name',
        'last_name',
        'company_name',
        'email_address',
        'phone_number',
        'square_reference_id',
        'square_customer_id',
        'note',
        'birthday',
        'address',
        'status',
    ];

    protected $casts = [
        'address'    => 'array',
        'birthday'   => 'date',
    ];
}
