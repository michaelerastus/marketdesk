<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $hidden = ['shopper','checkout_token','attempt_key','refund_key','claim_token'];
    protected $casts = [
        'items'=>'array','amount'=>'integer','http_status'=>'integer',
        'paid_at'=>'datetime','refunded_at'=>'datetime',
    ];

    public function events()
    {
        return $this->hasMany(PaymentEvent::class)->latest('id');
    }
}
