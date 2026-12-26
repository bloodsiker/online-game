<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class AdminImageStorage
{
    public function storeOnPublicDisk(UploadedFile $file, string $directory): string
    {
        $path = $file->store($this->monthlyDirectory($directory), 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Не удалось сохранить изображение.');
        }

        return $path;
    }

    /**
     * Удаляет с диска 'public' старую картинку перед заменой на новую.
     * Пустые значения и готовые URL (/storage/..., /img/..., http...) не трогает.
     */
    public function deleteFromPublicDisk(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function monthlyDirectory(string $directory): string
    {
        $directory = trim($directory, '/');

        if ($directory === '') {
            throw new RuntimeException('Не указана директория для изображения.');
        }

        return $directory.'/'.now()->format('Y/m');
    }
}
