<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Buku alamat pembeli (PRD §5.7a). Selalu tepat satu alamat utama bila ada alamat.
 */
class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('addresses.index', [
            'addresses' => $request->user()->addresses()->with('city:id,name')->orderByDesc('is_default')->latest()->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('addresses.form', ['address' => new Address, 'cities' => $this->cities(), 'redirect' => $request->query('redirect')]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $address = new Address($request->validated());
        $address->user_id = $user->id;
        $address->is_default = ! $user->addresses()->exists();
        $address->save();

        return $this->back($request, 'Alamat disimpan.');
    }

    public function edit(Address $address): View
    {
        Gate::authorize('update', $address);

        return view('addresses.form', ['address' => $address, 'cities' => $this->cities(), 'redirect' => null]);
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);
        $address->update($request->validated());

        return $this->back($request, 'Alamat diperbarui.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
            }
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat dihapus.');
    }

    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Alamat utama diganti.');
    }

    private function back(Request $request, string $message): RedirectResponse
    {
        // Kembali ke checkout bila datang dari sana (hanya path internal).
        $redirect = (string) $request->input('redirect');
        if ($redirect !== '' && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            return redirect($redirect)->with('success', $message);
        }

        return redirect()->route('addresses.index')->with('success', $message);
    }

    private function cities()
    {
        return City::query()->orderBy('name')->get(['id', 'name', 'province_name']);
    }
}
