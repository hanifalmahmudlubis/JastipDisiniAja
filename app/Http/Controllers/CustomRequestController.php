<?php

namespace App\Http\Controllers;

use App\Models\CustomRequest;
use App\Models\Trip;
use App\Services\CustomRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pembeli: ajukan & pantau request barang custom.
 */
class CustomRequestController extends Controller
{
    public function index(Request $request): View
    {
        return view('custom-requests.index', [
            'requests' => CustomRequest::query()->where('buyer_id', $request->user()->id)
                ->with(['trip:id,title,seller_id', 'trip.seller:id,name'])
                ->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request, Trip $trip, CustomRequestService $service): RedirectResponse
    {
        abort_unless(Gate::allows('view', $trip), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'reference_url' => ['nullable', 'url:http,https', 'max:500'],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
        ], [], ['name' => 'nama barang', 'description' => 'keterangan', 'reference_url' => 'link referensi', 'qty' => 'jumlah']);

        $service->submit($request->user(), $trip, $data);

        return back()->with('success', 'Permintaan terkirim ke penjual. Kamu dapat notifikasi saat dijawab.');
    }

    public function cancel(CustomRequest $customRequest, CustomRequestService $service): RedirectResponse
    {
        Gate::authorize('cancel', $customRequest);
        $service->cancel($customRequest);

        return back()->with('success', 'Permintaan dibatalkan.');
    }
}
