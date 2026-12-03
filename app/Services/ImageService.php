<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kompres & simpan gambar publik (PRD §9: gambar dikompres/dibatasi ukurannya).
 * Memakai ext GD bawaan PHP — tanpa package tambahan.
 */
class ImageService
{
    /** ±40 MP: di atas ini decode GD bisa memakan ratusan MB (decompression bomb). */
    public const MAX_PIXELS = 40_000_000;

    public function storePublic(UploadedFile $file, string $dir, int $maxSide = 1600, int $maxPixels = self::MAX_PIXELS): string
    {
        $this->ensureReasonableSize($file, $maxPixels);
        $image = $this->orient($this->decode($file), $file);

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));

        if ($scale < 1) {
            $newW = (int) round($width * $scale);
            $newH = (int) round($height * $scale);
            $resized = imagecreatetruecolor($newW, $newH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        [$extension, $binary] = $this->encode($image);
        imagedestroy($image);

        $path = trim($dir, '/').'/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Tolak dari header saja, sebelum piksel didekode ke memori. */
    private function ensureReasonableSize(UploadedFile $file, int $maxPixels): void
    {
        $size = @getimagesize($file->getRealPath());

        if ($size === false) {
            throw new DomainRuleException('File gambar tidak bisa dibaca. Coba pakai foto JPG atau PNG lain.');
        }

        if ($maxPixels < $size[0] * $size[1]) {
            throw new DomainRuleException('Resolusi gambar terlalu besar. Perkecil fotonya (mis. maks 4000×4000 piksel) lalu unggah lagi.');
        }
    }

    /** Foto HP menyimpan arah putar di EXIF; terapkan agar foto potret tidak tampil miring. */
    private function orient(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        return $rotated;
    }

    private function decode(UploadedFile $file): GdImage
    {
        $data = file_get_contents($file->getRealPath());
        $image = $data !== false ? @imagecreatefromstring($data) : false;

        if (! $image instanceof GdImage) {
            throw new DomainRuleException('File gambar tidak bisa dibaca. Coba pakai foto JPG atau PNG lain.');
        }

        return $image;
    }

    /** @return array{0: string, 1: string} */
    private function encode(GdImage $image): array
    {
        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($image, null, 80);
            $extension = 'webp';
        } else {
            imagejpeg($image, null, 80);
            $extension = 'jpg';
        }

        return [$extension, (string) ob_get_clean()];
    }
}
