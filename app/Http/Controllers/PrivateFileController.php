<?php

namespace App\Http\Controllers;

use App\Models\SellerProfile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan file privat setelah cek policy (CLAUDE.md §Keamanan: upload private via controller).
 */
class PrivateFileController extends Controller
{
    public function sellerDocument(SellerProfile $profile, string $type): StreamedResponse
    {
        $column = match ($type) {
            'selfie' => 'selfie_path',
            'id_document' => 'id_document_path',
            default => abort(404),
        };

        Gate::authorize('viewDocuments', $profile);

        $path = $profile->getAttribute($column);
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
