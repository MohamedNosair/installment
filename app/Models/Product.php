<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'user_id',
        'branch_id',
        'name',
        'description',
        'price',
        'sku',
        'is_active',
        'stock_quantity',
        'track_stock',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function addStock(int $quantity, string $reason, ?string $reference = null, ?string $notes = null): void
    {
        StockMovement::create([
            'product_id' => $this->id,
            'branch_id' => $this->branch_id,
            'type' => 'in',
            'quantity' => $quantity,
            'reason' => $reason,
            'reference' => $reference,
            'notes' => $notes,
        ]);

        $this->increment('stock_quantity', $quantity);
    }

    public function deductStock(int $quantity, string $reason, ?string $reference = null, ?string $notes = null): void
    {
        StockMovement::create([
            'product_id' => $this->id,
            'branch_id' => $this->branch_id,
            'type' => 'out',
            'quantity' => $quantity,
            'reason' => $reason,
            'reference' => $reference,
            'notes' => $notes,
        ]);

        $this->decrement('stock_quantity', $quantity);
    }
}
