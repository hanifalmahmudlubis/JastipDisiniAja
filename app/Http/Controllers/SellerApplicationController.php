<?php

namespace App\Http\Controllers;

use App\Http\Requests\SellerApplicationRequest;
use App\Models\City;
use App\Models\Setting;
use App\Services\SellerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerApplicationController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isSeller()) {
            return redirect()->route('seller.dashboard');
        }
        abort_if($user->isAdmin(), 403, 'Akun admin tidak bisa mengajukan diri sebagai penjual.');

        abort_unless(Setting::bool('seller_registration_enabled', true), 403, 'Pendaftaran penjual sedang ditutup.');

        return view('seller.apply', [
            'profile' => $user->sellerProfile,
            'cities' => City::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(SellerApplicationRequest $request, SellerApplicationService $service): RedirectResponse
    {
        $service->submit(
            $request->user(),
            $request->profileData(),
            $request->file('selfie'),
            $request->file('id_document'),
        );

        return redirect()->route('seller.apply')
            ->with('success', 'Pengajuan terkirim. Admin akan meninjau dalam 1×24 jam.');
    }
}
