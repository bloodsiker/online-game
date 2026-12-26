<?php

namespace App\Http\Controllers;

use App\Services\Media\AdminImageStorage;

abstract class Controller
{
    /**
     * Удаляет с диска 'public' старую картинку перед заменой на новую.
     *
     * Пропускает пустые значения и значения, не являющиеся чистым
     * относительным путём диска (готовые URL вида /storage/..., /img/..., http...) —
     * см. resolve_storage_image_url().
     */
    protected function deleteStorageImage(?string $path): void
    {
        (new AdminImageStorage)->deleteFromPublicDisk($path);
    }
}
