<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model: Customer
 *
 * Purpose: Master data for the clients we sell to. Supports soft deletion so that
 * historical Sales Invoices pointing to a deleted customer don't break.
 */
class Customer extends Model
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
