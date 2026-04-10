<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SquareupPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'customer_profile_uuid',
        'card_uuid',                    // reference to your SquareupCard
        'square_payment_id',            // Square's payment ID
        'amount',
        'currency',
        'status',
        'receipt_url',
        'note',
        'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];
}
