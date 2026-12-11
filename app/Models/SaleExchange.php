<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleExchange extends Model
{
    protected $fillable = [
        'sale_item_id',
        'from_variant_id',
        'to_variant_id',
        'user_id',
        'quantity',
        'price_adjustment',
        'notes',
    ];

    protected function casts(): array
    {
        return ['price_adjustment' => 'decimal:2'];
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function fromVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'from_variant_id');
    }

    public function toVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'to_variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
