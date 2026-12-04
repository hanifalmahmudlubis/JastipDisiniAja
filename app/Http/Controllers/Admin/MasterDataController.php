<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannedWord;
use App\Models\Category;
use App\Models\City;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master data (PRD §5.12): kategori (termasuk kategori terbatas), kata terlarang, kota.
 */
class MasterDataController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function categories(): View
    {
        return view('admin.master.categories', [
            'categories' => Category::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $this->validateCategory($request);
        $category = Category::create($data);
        $this->audit->log('category.created', $category, [], $data);

        return back()->with('success', "Kategori \"{$category->name}\" ditambahkan.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validateCategory($request, $category);
        $old = $category->only(array_keys($data));
        $category->update($data);
        $this->audit->log('category.updated', $category, $old, $data);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists()) {
            return back()->with('error', 'Kategori masih dipakai produk. Tandai sebagai terbatas atau ganti nama saja.');
        }

        $this->audit->log('category.deleted', $category, $category->only(['name', 'slug']));
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    public function bannedWords(): View
    {
        return view('admin.master.banned-words', ['words' => BannedWord::query()->orderBy('word')->get()]);
    }

    public function storeBannedWord(Request $request): RedirectResponse
    {
        $request->merge(['word' => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $request->input('word'))))]);
        $data = $request->validate(['word' => ['required', 'string', 'min:2', 'max:80', 'unique:banned_words,word']], [], ['word' => 'kata']);

        $word = BannedWord::create($data);
        $this->audit->log('banned_word.created', $word, [], $data);

        return back()->with('success', "\"{$word->word}\" ditambahkan. Produk baru/diubah yang memuatnya akan ditahan untuk ditinjau.");
    }

    public function destroyBannedWord(BannedWord $bannedWord): RedirectResponse
    {
        $this->audit->log('banned_word.deleted', $bannedWord, ['word' => $bannedWord->word]);
        $bannedWord->delete();

        return back()->with('success', 'Kata dihapus dari daftar.');
    }

    public function cities(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return view('admin.master.cities', [
            'cities' => City::query()
                ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')
                    ->orWhere('province_name', 'like', '%'.addcslashes($q, '%_\\').'%')))
                ->orderBy('province_name')->orderBy('name')->paginate(50)->withQueryString(),
            'q' => $q,
        ]);
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80', Rule::unique('categories', 'name')->ignore($category)],
            'is_restricted' => ['nullable', 'boolean'],
        ], [], ['name' => 'nama kategori']);

        $slug = Str::slug($data['name']);
        if (Category::query()->where('slug', $slug)->when($category, fn ($q) => $q->whereKeyNot($category->id))->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        return ['name' => $data['name'], 'slug' => $slug, 'is_restricted' => $request->boolean('is_restricted')];
    }
}
