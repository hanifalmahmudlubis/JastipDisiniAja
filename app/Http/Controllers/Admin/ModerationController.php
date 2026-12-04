<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Models\Trip;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Antrean moderasi (PRD §5.12): produk tertahan otomatis, produk & trip, ulasan.
 */
class ModerationController extends Controller
{
    public const TABS = ['held' => 'Produk tertahan', 'products' => 'Produk disembunyikan', 'trips' => 'Trip', 'reviews' => 'Ulasan'];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'held';
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        $items = match ($tab) {
            'held', 'products' => Product::query()
                ->with(['trip:id,title,seller_id', 'trip.seller:id,name', 'category:id,name'])
                ->where('status', $tab === 'held' ? ProductStatus::Held : ProductStatus::Hidden)
                ->when($q !== '', fn ($b) => $b->where('name', 'like', $like))
                ->latest('updated_at')->paginate(20),
            'trips' => Trip::query()->with(['seller:id,name', 'destinationCity:id,name'])
                ->when($q !== '', fn ($b) => $b->where('title', 'like', $like))
                ->when($request->boolean('hidden'), fn ($b) => $b->where('status', TripStatus::Hidden))
                ->latest('id')->paginate(20),
            'reviews' => Review::query()->with(['buyer:id,name', 'seller:id,name'])
                ->withCount(['reports as open_reports_count' => fn ($r) => $r->whereIn('status', ['open', 'reviewing'])])
                ->when($q !== '', fn ($b) => $b->where('comment', 'like', $like))
                ->when($request->boolean('hidden'), fn ($b) => $b->where('is_hidden', true))
                ->orderByDesc('open_reports_count')->latest('id')->paginate(20),
        };

        return view('admin.moderation.index', ['tab' => $tab, 'items' => $items->withQueryString(), 'q' => $q]);
    }

    public function approveProduct(Request $request, Product $product, ModerationService $moderation): RedirectResponse
    {
        $moderation->approveProduct($product, $request->user());

        return back()->with('success', "\"{$product->name}\" disetujui dan tampil di katalog.");
    }

    public function hideProduct(Request $request, Product $product, ModerationService $moderation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'alasan']);
        $moderation->hideProduct($product, $request->user(), $data['reason']);

        return back()->with('success', "\"{$product->name}\" disembunyikan.");
    }

    public function unhideProduct(Request $request, Product $product, ModerationService $moderation): RedirectResponse
    {
        $moderation->unhideProduct($product, $request->user());

        return back()->with('success', "\"{$product->name}\" tampil lagi.");
    }

    public function hideReview(Request $request, Review $review, ModerationService $moderation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'alasan']);
        $moderation->setReviewHidden($review, $request->user(), true, $data['reason']);

        return back()->with('success', 'Ulasan disembunyikan dan tidak dihitung di rating.');
    }

    public function unhideReview(Request $request, Review $review, ModerationService $moderation): RedirectResponse
    {
        $moderation->setReviewHidden($review, $request->user(), false);

        return back()->with('success', 'Ulasan tampil lagi.');
    }
}
