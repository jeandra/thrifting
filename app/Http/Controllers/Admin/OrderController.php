<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateFulfillmentRequest;
use App\Jobs\SendOrderNotification;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderStateMachine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Fulfillment steps an admin can drive from the order page; payment-driven states are not touched here.
     *
     * @var array<string, array{target: OrderStatus, label: string}>
     */
    private const ACTIONS = [
        'process' => ['target' => OrderStatus::Processing, 'label' => 'Tandai diproses'],
        'pack' => ['target' => OrderStatus::Packed, 'label' => 'Tandai dikemas'],
        'ship' => ['target' => OrderStatus::Shipped, 'label' => 'Tandai dikirim'],
        'deliver' => ['target' => OrderStatus::Delivered, 'label' => 'Tandai diterima'],
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $status = (string) $request->query('status', '');
        $term = trim((string) $request->query('q', ''));

        $query = Order::query()->with(['user', 'payment'])->latest('id');

        if (OrderStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->whereLike('order_number', $like)
                    ->orWhereHas('user', fn (Builder $user) => $user->whereLike('email', $like)->orWhereLike('name', $like));
            });
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'q' => $term,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('manage', $order);

        $order->loadMissing(['items', 'shippingAddress', 'user', 'payment', 'reservations']);
        $events = $order->payment?->events()->latest('received_at')->get() ?? collect();

        return view('admin.orders.show', [
            'order' => $order,
            'events' => $events,
            'actions' => $this->availableActions(OrderStatus::from((string) $order->getRawOriginal('status'))),
        ]);
    }

    public function updateFulfillment(
        UpdateFulfillmentRequest $request,
        Order $order,
        OrderStateMachine $machine,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorize('manage', $order);

        $data = $request->validated();
        $action = (string) $data['action'];
        $target = self::ACTIONS[$action]['target'] ?? null;

        if ($target === null) {
            return back()->with('error', 'Aksi fulfillment tidak dikenal.');
        }

        try {
            DB::transaction(function () use ($order, $target, $data, $machine, $audit, $request): void {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
                $from = OrderStatus::from((string) $locked->getRawOriginal('status'));

                $machine->transition($locked, $target);

                $changes = ['status' => ['from' => $from->value, 'to' => $target->value]];

                if ($target === OrderStatus::Shipped) {
                    $locked->forceFill([
                        'shipping_carrier' => (string) $data['carrier'],
                        'tracking_number' => (string) $data['tracking_number'],
                        'shipped_at' => now(),
                    ])->save();

                    $changes['shipping_carrier'] = $locked->shipping_carrier;
                    $changes['tracking_number'] = $locked->tracking_number;
                }

                if ($target === OrderStatus::Delivered) {
                    $locked->forceFill(['delivered_at' => now()])->save();
                }

                if ($target === OrderStatus::Shipped) {
                    SendOrderNotification::dispatch($locked->getKey(), 'order.shipped')->afterCommit();
                } elseif ($target === OrderStatus::Delivered) {
                    SendOrderNotification::dispatch($locked->getKey(), 'order.delivered')->afterCommit();
                }

                $audit->record($request->user(), 'order.status_changed', $locked, $changes, $request->ip());
            });
        } catch (InvalidOrderTransition $exception) {
            return back()->with('error', 'Status pesanan tidak bisa diubah ke tahap itu.');
        }

        return back()->with('status', 'Status pesanan diperbarui.');
    }

    /**
     * @return list<array{action: string, label: string}>
     */
    private function availableActions(OrderStatus $status): array
    {
        $machine = app(OrderStateMachine::class);

        return collect(self::ACTIONS)
            ->filter(fn (array $definition): bool => $machine->canTransition($status, $definition['target']))
            ->map(fn (array $definition, string $action): array => ['action' => $action, 'label' => $definition['label']])
            ->values()
            ->all();
    }
}
