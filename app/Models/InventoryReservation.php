<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReservation extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'product_id', 'quantity', 'status', 'expires_at', 'confirmed_at', 'released_at'];

    protected function casts(): array
    {
        return ['status' => ReservationStatus::class, 'quantity' => 'integer', 'expires_at' => 'datetime', 'confirmed_at' => 'datetime', 'released_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
