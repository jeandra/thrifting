<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $term = trim((string) $request->query('q', ''));

        $customers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->withCount('orders')
            ->withSum(
                ['orders as paid_total' => fn (Builder $query) => $query->where('payment_status', PaymentStatus::Paid->value)],
                'total',
            )
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn (Builder $builder) => $builder
                    ->whereLike('name', $like)
                    ->orWhereLike('email', $like));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'q' => $term,
        ]);
    }
}
