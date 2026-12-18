<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'reference_number',
        'status',
        'total_amount',
        'currency',
        'customer_name',
        'customer_email',
        'customer_phone',
        'payment_gateway',
        'gateway_reference',
        'cancelled_at',
        'cancelled_reason',
        'cancelled_by',
        'refunded_at',
        'refund_amount',
        'refund_reason',
        'refund_reference',
        'refunded_by',
        'admin_note',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cancelledByUser()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function refundedByUser()
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }
}
