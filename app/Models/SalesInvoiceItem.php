<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceItem extends Model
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
        'unit_price_snapshot' => 'decimal:4',
        'line_discount' => 'decimal:4',
        'tax' => 'decimal:4',
        'line_total' => 'decimal:4',
    ];

    /** @return BelongsTo<SalesInvoice, $this> */
    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted()
    {
        static::saving(function ($item) {
            $base = bcmul((string) $item->quantity, (string) $item->unit_price_snapshot, 4);
            $afterDiscount = bcsub($base, (string) $item->line_discount, 4);
            $item->line_total = bcadd($afterDiscount, (string) $item->tax, 4);
        });
    }
}
