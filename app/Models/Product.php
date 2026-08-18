<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model: Product
 *
 * Purpose: The core entity of the inventory system representing a physical or sellable good.
 * Note: 'current_stock' is purposefully omitted here. Inventory balance is always dynamically
 * calculated by summing the StockMovement records to guarantee consistency and trace logic.
 */
class Product extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sku', 'barcode', 'name', 'category_id', 'unit_id',
        'default_purchase_price', 'default_sale_price',
        'min_stock_level', 'is_active', 'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'default_purchase_price' => 'decimal:2',
        'default_sale_price' => 'decimal:2',
        'min_stock_level' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
