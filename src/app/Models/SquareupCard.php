<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SquareupCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'customer_profile_uuid',
        'square_customer_id',
        'card_id',
        'last_4',
        'card_brand',
        'exp_month',
        'exp_year',
        'cardholder_name',
        'status',
        'metadata',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'metadata'   => 'array',
        'exp_month'  => 'integer',
        'exp_year'   => 'integer',
    ];
}
