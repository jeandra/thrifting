<?php

namespace App\Jobs;

use App\Actions\Inventory\InventoryReservationAction;
use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Models\Order;
use App\Services\Orders\OrderStateMachine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredReservations implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public function handle(InventoryReservationAction $reservations, OrderStateMachine $orders): void
    {
        if ($reservations->releaseExpired() === 0) {
            return;
        }

        $stale = Order::query()
            ->where('status', OrderStatus::PendingPayment->value)
            ->has('reservations')
            ->whereDoesntHave('reservations', fn ($query) => $query->whereIn('status', [
                ReservationStatus::Pending->value,
                ReservationStatus::Confirmed->value,
            ]))
            ->pluck('id');

        foreach ($stale as $id) {
            DB::transaction(function () use ($id, $orders): void {
                $order = Order::query()->lockForUpdate()->find($id);

                if ($order === null || $order->getRawOriginal('status') !== OrderStatus::PendingPayment->value) {
                    return;
                }

                $orders->transition($order, OrderStatus::Cancelled);
            });
        }
    }
}
