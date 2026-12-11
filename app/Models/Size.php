<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Size extends Model
{
    protected $fillable = ['eu_size', 'uk_size', 'us_size', 'sort_order'];

    protected function casts(): array
    {
        return [
            'eu_size' => 'decimal:1',
            'uk_size' => 'decimal:1',
            'us_size' => 'decimal:1',
        ];
    }

    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}
