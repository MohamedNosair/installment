<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'user_id',
        'branch_id',
        'customer_id',
        'invoice_number',
        'invoice_date',
        'subtotal',
        'down_payment',
        'total_amount',
        'payment_method',
        'num_months',
        'status',
        'notes',
        'share_token',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'subtotal' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return $this->installments->sum('paid_amount');
    }

    public function getRemainingAttribute(): float
    {
        return $this->total_amount - $this->paid_amount;
    }

    public static function generateInvoiceNumber(int $branchId): string
    {
        $last = static::where('branch_id', $branchId)->orderByDesc('id')->value('invoice_number');
        $next = 1;
        if ($last && preg_match('/INV-(\d+)/', $last, $m)) {
            $next = (int) $m[1] + 1;
        }
        return 'INV-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
