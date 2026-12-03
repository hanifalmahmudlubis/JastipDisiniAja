<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Services\SellerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SellerApplicationController extends Controller
{
    public function index(): View
    {
        return view('admin.seller-applications.index', [
            'applications' => SellerProfile::query()
                ->with(['user:id,name,email', 'city:id,name'])
                ->where('verification_status', VerificationStatus::Pending)
                ->oldest('submitted_at')
                ->paginate(20),
        ]);
    }

    public function show(SellerProfile $profile): View
    {
        Gate::authorize('verify', $profile);

        return view('admin.seller-applications.show', [
            'profile' => $profile->load(['user', 'city']),
        ]);
    }

    public function approve(Request $request, SellerProfile $profile, SellerApplicationService $service): RedirectResponse
    {
        Gate::authorize('verify', $profile);
        $service->approve($profile, $request->user());

        return redirect()->route('admin.seller-applications.index')
            ->with('success', "{$profile->shop_name} sekarang penjual terverifikasi.");
    }

    public function reject(Request $request, SellerProfile $profile, SellerApplicationService $service): RedirectResponse
    {
        Gate::authorize('verify', $profile);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $service->reject($profile, $request->user(), $data['reason']);

        return redirect()->route('admin.seller-applications.index')
            ->with('success', "Pengajuan {$profile->shop_name} ditolak.");
    }
}
