<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Model: StockMovement
 *
 * Purpose: Acts as the unchangeable ledger and absolute source of truth for all inventory levels.
 * Instead of maintaining a 'current_stock' column that can get out of sync, the system sums up
 * these movements to determine real-time availability.
 *
 * In/Out Rules:
 * - Positive quantities indicate stock entering the business (e.g. Purchase, Sale Return, Adjustment In)
 * - Negative quantities indicate stock leaving the business (e.g. Sale, Purchase Return, Adjustment Out)
 */
class StockMovement extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:4',
    ];

    public const TYPE_OPENING_BALANCE = 'opening_balance';

    public const TYPE_PURCHASE_IN = 'purchase_in';

    public const TYPE_SALE_OUT = 'sale_out';

    public const TYPE_SALE_RETURN_IN = 'sale_return_in';

    public const TYPE_PURCHASE_RETURN_OUT = 'purchase_return_out';

    public const TYPE_ADJUSTMENT_IN = 'adjustment_in';

    public const TYPE_ADJUSTMENT_OUT = 'adjustment_out';

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
