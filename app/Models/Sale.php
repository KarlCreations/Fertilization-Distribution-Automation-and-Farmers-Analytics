<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use SoftDeletes;

    protected $table = 'erp_sales';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sale_date',
        'farmer_id',
        'commodity_id',
        'depot_id',
        'zone_id',
        'distributor',
        'quantity',
        'price_per_unit',
        'total_amount',
        'paid_amount',
        'payment_status',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'quantity' => 'decimal:2',
            'price_per_unit' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SaleStockAllocation::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
