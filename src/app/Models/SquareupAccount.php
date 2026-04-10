<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class SquareupAccount extends Model
{
    /** @use HasFactory<\Database\Factories\SquareupAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'company_uuid',
        'created_by_uuid',
        'access_token',
        'application_id',
        'location_id',
        'environment',
        'status',
    ];

    protected $casts = [
        'access_token'   => 'encrypted',
    ];


    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Uuid::uuid4()->toString();
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
}
