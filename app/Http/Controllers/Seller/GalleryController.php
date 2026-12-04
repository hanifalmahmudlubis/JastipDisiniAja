<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Models\Setting;
use App\Services\GalleryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Galeri penjual (CRUD): gambar tampil di beranda pembeli dan menjadi gambar kartu jastip yang dikaitkan.
 */
class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        return view('seller.gallery.index', [
            'images' => $request->user()->galleryImages()->with('trip:id,title')->latest('id')->get(),
            'limit' => GalleryService::MAX_PER_SELLER,
        ]);
    }

    public function create(Request $request): View
    {
        return view('seller.gallery.form', ['image' => new GalleryImage, 'trips' => $this->trips($request)]);
    }

    public function store(Request $request, GalleryService $gallery): RedirectResponse
    {
        $data = $this->validated($request, imageRequired: true);
        $gallery->add($request->user(), $request->file('image'), $data['caption'] ?? null, $data['trip_id'] ?? null);

        return redirect()->route('seller.gallery.index')->with('success', 'Gambar ditambahkan. Bila dikaitkan ke jastip, gambar ini tampil di kartu jastip tersebut.');
    }

    public function edit(Request $request, GalleryImage $gallery): View
    {
        Gate::authorize('update', $gallery);

        return view('seller.gallery.form', ['image' => $gallery, 'trips' => $this->trips($request)]);
    }

    public function update(Request $request, GalleryImage $gallery, GalleryService $service): RedirectResponse
    {
        Gate::authorize('update', $gallery);
        $data = $this->validated($request, imageRequired: false);
        $service->update($gallery, $data['caption'] ?? null, $data['trip_id'] ?? null, $request->file('image'));

        return redirect()->route('seller.gallery.index')->with('success', 'Gambar diperbarui.');
    }

    public function destroy(GalleryImage $gallery, GalleryService $service): RedirectResponse
    {
        Gate::authorize('delete', $gallery);
        $service->delete($gallery);

        return redirect()->route('seller.gallery.index')->with('success', 'Gambar dihapus.');
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        return $request->validate([
            'image' => [$imageRequired ? 'required' : 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.Setting::int('upload_max_kb', 2048)],
            'caption' => ['nullable', 'string', 'max:120'],
            // Hanya jastip milik penjual sendiri yang boleh dikaitkan.
            'trip_id' => ['nullable', 'integer', Rule::exists('trips', 'id')->where('seller_id', $request->user()->id)],
        ], [], ['image' => 'gambar', 'caption' => 'keterangan', 'trip_id' => 'jastip']);
    }

    private function trips(Request $request)
    {
        return $request->user()->trips()->latest('id')->pluck('title', 'id');
    }
}
