<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentProof extends Model
{
    protected $fillable = [
        'subscription_payment_id', 'file_path', 'original_name', 'mime_type', 'file_size',
    ];

    public function payment()
    {
        return $this->belongsTo(SubscriptionPayment::class, 'subscription_payment_id');
    }
}
