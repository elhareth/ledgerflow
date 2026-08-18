<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model: Supplier
 *
 * Purpose: Master data for the vendors we purchase from. Preserves historical
 * integrity of Purchase Invoices via SoftDeletes.
 */
class Supplier extends Model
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
        'name', 'phone', 'email', 'address', 'tax_identifier', 'is_active', 'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
