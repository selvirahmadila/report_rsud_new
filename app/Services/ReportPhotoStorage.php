<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ReportPhotoStorage
{
    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');
        if ($path === false) {
            throw new RuntimeException('Foto laporan gagal disimpan.');
        }

        $publicPath = public_path('storage/' . $path);
        File::ensureDirectoryExists(dirname($publicPath));
        if (!File::copy(Storage::disk('public')->path($path), $publicPath)) {
            Storage::disk('public')->delete($path);

            throw new RuntimeException('Foto laporan gagal disiapkan untuk ditampilkan.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk('public')->delete($path);
        File::delete(public_path('storage/' . $path));
    }
}
