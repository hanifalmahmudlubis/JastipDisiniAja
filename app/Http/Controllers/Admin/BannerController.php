<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin mengelola banner beranda (gambar iklan/pengumuman, bergeser tiap 5 detik). */
class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', [
            'banners' => Banner::query()->orderBy('sort')->orderBy('id')->get(),
            'max' => BannerService::MAX_BANNERS,
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner(['is_active' => true, 'sort' => 0])]);
    }

    public function store(Request $request, BannerService $banners): RedirectResponse
    {
        $data = $this->validated($request, true);
        $banners->create($data, $request->file('image'));

        return redirect()->route('admin.banners.index')->with('success', 'Banner ditambahkan dan tampil di beranda.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', ['banner' => $banner]);
    }

    public function update(Request $request, Banner $banner, BannerService $banners): RedirectResponse
    {
        $banners->update($banner, $this->validated($request, false), $request->file('image'));

        return redirect()->route('admin.banners.index')->with('success', 'Banner diperbarui.');
    }

    public function destroy(Banner $banner, BannerService $banners): RedirectResponse
    {
        $banners->delete($banner);

        return redirect()->route('admin.banners.index')->with('success', 'Banner dihapus.');
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'image' => [$imageRequired ? 'required' : 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'title' => ['nullable', 'string', 'max:120'],
            // Tautan: alamat internal ("/trips") atau http(s) — tidak boleh javascript:.
            'link_url' => ['nullable', 'string', 'max:500', function ($attribute, $value, $fail) {
                $ok = (str_starts_with($value, '/') && ! str_starts_with($value, '//')) || (bool) preg_match('#^https?://[^\s]+$#i', $value);
                if (! $ok) {
                    $fail('Tautan harus diawali / (halaman di situs ini) atau https://.');
                }
            }],
            'sort' => ['nullable', 'integer', 'between:0,999'],
        ], [], ['image' => 'gambar banner', 'title' => 'judul', 'link_url' => 'tautan', 'sort' => 'urutan']);

        return [
            'title' => $data['title'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'sort' => (int) ($data['sort'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
