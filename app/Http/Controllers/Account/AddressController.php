<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
use App\Http\Requests\Account\UpdateAddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Address::class);

        return view('account.addresses.index', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Address::class);

        return view('account.addresses.create', [
            'address' => new Address,
        ]);
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $this->authorize('create', Address::class);

        DB::transaction(function () use ($request) {
            $user = $request->user();
            $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create([
                ...$request->validated(),
                'is_default' => $isDefault,
            ]);
        });

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Alamat disimpan.');
    }

    public function edit(Address $address): View
    {
        $this->authorize('update', $address);

        return view('account.addresses.edit', [
            'address' => $address,
        ]);
    }

    public function update(UpdateAddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        DB::transaction(function () use ($request, $address) {
            $data = $request->validated();
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                $address->user->addresses()->update(['is_default' => false]);
            }

            $address->fill([...$data, 'is_default' => $isDefault]);
            $address->save();
        });

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Alamat diperbarui.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        $address->delete();

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Alamat dihapus.');
    }
}
