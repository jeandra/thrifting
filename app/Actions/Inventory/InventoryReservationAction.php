<?php

namespace App\Actions\Inventory;

use App\Enums\ReservationStatus;
use App\Exceptions\InventoryReservationException;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryReservationAction
{
    public function reserve(Order $order, Product $product, int $quantity, int $ttl = 30): InventoryReservation
    {
        if ($quantity < 1) {
            throw new InventoryReservationException('Reservation quantity must be positive.');
        }

        return DB::transaction(function () use ($order, $product, $quantity, $ttl): InventoryReservation {
            $existing = InventoryReservation::query()
                ->where('order_id', $order->getKey())
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $status = ReservationStatus::from($existing->getRawOriginal('status'));

                if ($status === ReservationStatus::Pending && $this->isExpired($existing)) {
                    $this->releaseLocked($existing);
                } else {
                    if ($status !== ReservationStatus::Pending) {
                        throw new InventoryReservationException('This order already has a non-pending reservation for the product.');
                    }

                    return $existing;
                }
            }

            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            if ($lockedProduct->availableQuantity() < $quantity) {
                throw new InventoryReservationException('Insufficient inventory for reservation.');
            }

            $lockedProduct->decrement('quantity', $quantity);

            return InventoryReservation::query()->create([
                'order_id' => $order->getKey(),
                'product_id' => $product->getKey(),
                'quantity' => $quantity,
                'status' => ReservationStatus::Pending,
                'expires_at' => now()->addMinutes($ttl),
            ]);
        });
    }

    public function confirm(InventoryReservation $reservation): InventoryReservation
    {
        $expired = false;
        $confirmed = DB::transaction(function () use ($reservation, &$expired): InventoryReservation {
            $locked = InventoryReservation::query()->lockForUpdate()->findOrFail($reservation->getKey());
            if ($this->status($locked) === ReservationStatus::Confirmed) {
                return $locked;
            }
            if ($this->status($locked) === ReservationStatus::Released) {
                throw new InventoryReservationException('Cannot confirm a released reservation.');
            }
            if ($this->isExpired($locked)) {
                $this->releaseLocked($locked);
                $expired = true;

                return $locked;
            }

            $locked->forceFill([
                'status' => ReservationStatus::Confirmed,
                'confirmed_at' => now(),
            ])->save();

            return $locked;
        });

        if ($expired) {
            throw new InventoryReservationException('Cannot confirm an expired reservation.');
        }

        return $confirmed;
    }

    public function release(InventoryReservation $reservation): InventoryReservation
    {
        return DB::transaction(function () use ($reservation): InventoryReservation {
            $locked = InventoryReservation::query()->lockForUpdate()->findOrFail($reservation->getKey());
            if ($this->status($locked) === ReservationStatus::Released) {
                return $locked;
            }
            if ($this->status($locked) === ReservationStatus::Confirmed) {
                throw new InventoryReservationException('Cannot release a confirmed reservation.');
            }

            return $this->releaseLocked($locked);
        });
    }

    public function releaseExpired(): int
    {
        $released = 0;
        InventoryReservation::query()
            ->where('status', ReservationStatus::Pending)
            ->where('expires_at', '<=', now())
            ->pluck('id')
            ->each(function (int $id) use (&$released): void {
                DB::transaction(function () use ($id, &$released): void {
                    $reservation = InventoryReservation::query()->lockForUpdate()->find($id);
                    if ($reservation !== null && $this->status($reservation) === ReservationStatus::Pending && $this->isExpired($reservation)) {
                        $this->releaseLocked($reservation);
                        $released++;
                    }
                });
            });

        return $released;
    }

    private function status(InventoryReservation $reservation): ReservationStatus
    {
        return ReservationStatus::from($reservation->getRawOriginal('status'));
    }

    private function isExpired(InventoryReservation $reservation): bool
    {
        return Carbon::parse($reservation->getRawOriginal('expires_at'))->isPast();
    }

    private function releaseLocked(InventoryReservation $reservation): InventoryReservation
    {
        $product = Product::query()->lockForUpdate()->findOrFail($reservation->product_id);
        $product->increment('quantity', $reservation->quantity);
        $reservation->forceFill([
            'status' => ReservationStatus::Released,
            'released_at' => now(),
        ])->save();

        return $reservation;
    }
}
