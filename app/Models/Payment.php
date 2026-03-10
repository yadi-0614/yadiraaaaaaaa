<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'status',
        'reference',
        'provider_payment_id',
        'currency',
        'amount_cents',
        'cart_snapshot',
        'provider_payload',
        'paid_at',
    ];

    protected $casts = [
        'cart_snapshot' => 'array',
        'provider_payload' => 'array',
        'paid_at' => 'datetime',
    ];
}
