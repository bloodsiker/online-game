<?php

declare(strict_types=1);

namespace App\Modules\Interface\Presentation\Http;

use App\Modules\Interface\Presentation\Services\GameClientTranslations;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Отдаёт словарь переводов JS отдельным кэшируемым файлом (без сессии и cookies). */
final class GameTranslationsController
{
    public function __invoke(Request $request, string $locale, GameClientTranslations $translations): Response
    {
        $version = $translations->version($locale);
        // Устаревшая версия в адресе — короткий кэш, чтобы старая ссылка не закрепила старый словарь на год.
        $maxAge = $request->query('v') === $version ? 31536000 : 300;

        return response($translations->script($locale), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.$maxAge.($maxAge > 300 ? ', immutable' : ''),
        ]);
    }
}
