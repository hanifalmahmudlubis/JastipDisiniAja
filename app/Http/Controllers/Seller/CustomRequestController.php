<?php

namespace App\Http\Controllers\Seller;

use App\Enums\CustomRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Services\CustomRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Penjual: jawab request barang custom di trip miliknya.
 */
class CustomRequestController extends Controller
{
    public function index(Request $request): View
    {
        $pendingOnly = $request->query('status') !== 'all';

        return view('seller.custom-requests.index', [
            'requests' => CustomRequest::query()
                ->whereHas('trip', fn ($q) => $q->where('seller_id', $request->user()->id))
                ->with(['trip:id,title,close_order_at,status', 'buyer:id,name'])
                ->when($pendingOnly, fn ($q) => $q->where('status', CustomRequestStatus::Pending))
                ->latest('id')->paginate(20)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'pendingOnly' => $pendingOnly,
        ]);
    }

    public function quote(Request $request, CustomRequest $customRequest, CustomRequestService $service): RedirectResponse
    {
        Gate::authorize('respond', $customRequest);
        $data = $request->validate([
            'estimated_price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'jastip_fee' => ['required', 'integer', 'min:0', 'max:10000000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ], [], ['estimated_price' => 'harga', 'jastip_fee' => 'fee jastip', 'category_id' => 'kategori']);

        $product = $service->quote($customRequest, (int) $data['estimated_price'], (int) $data['jastip_fee'], (int) $data['category_id']);

        return back()->with('success', $product->held_reason
            ? 'Permintaan diterima, tapi barang ditahan untuk ditinjau admin: '.$product->held_reason
            : 'Permintaan diterima dan barang sudah masuk keranjang pembeli.');
    }

    public function reject(Request $request, CustomRequest $customRequest, CustomRequestService $service): RedirectResponse
    {
        Gate::authorize('respond', $customRequest);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'alasan']);
        $service->reject($customRequest, $data['reason']);

        return back()->with('success', 'Permintaan ditolak.');
    }
}
