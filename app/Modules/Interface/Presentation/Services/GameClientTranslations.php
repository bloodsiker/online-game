<?php

declare(strict_types=1);

namespace App\Modules\Interface\Presentation\Services;

use Illuminate\Translation\FileLoader;

/**
 * Словарь переводов для JS (window.gameTranslations).
 *
 * Раньше он встраивался в каждую страницу (~84 КБ на каждый кадр игры). Теперь это отдельный
 * файл /game-translations/{locale}?v={версия} (без .js: nginx отдаёт *.js как статику): браузер кэширует его надолго, а версия меняется
 * вместе с файлами переводов, поэтому после правки текстов игроки сразу получают новый словарь.
 */
final class GameClientTranslations
{
    public const LOCALES = ['ru', 'uk'];

    /** @var array<string, string> */
    private array $versions = [];

    /** @return array<string, string> */
    public function dictionary(string $locale): array
    {
        /** @var array<string, string> $lines */
        $lines = app('translator')->getLoader()->load($locale, '*', '*');

        // Ключи с разметкой нужны только серверным шаблонам; пары «ключ = значение» (почти весь ru.json)
        // не нужны: window.gameTranslate без перевода и так возвращает ключ.
        return array_filter(
            $lines,
            static fn (string $value, string $key): bool => $value !== $key && ! str_contains($key, '<'),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** Версия словаря: меняется при любой правке файлов переводов этого языка. */
    public function version(string $locale): string
    {
        return $this->versions[$locale] ??= substr(sha1(implode('|', array_map(
            static fn (string $file): string => $file.':'.filemtime($file).':'.filesize($file),
            $this->files($locale),
        ))), 0, 12);
    }

    public function script(string $locale): string
    {
        return 'window.gameTranslations = '
            .json_encode($this->dictionary($locale), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR)
            .";\n";
    }

    /** @return list<string> */
    private function files(string $locale): array
    {
        $loader = app('translator')->getLoader();
        $paths = [lang_path()];
        if ($loader instanceof FileLoader) {
            $paths = [...$paths, ...$loader->jsonPaths()];
        }

        $files = [];
        foreach (array_unique($paths) as $path) {
            $file = rtrim((string) $path, '/').'/'.$locale.'.json';
            if (is_file($file)) {
                $files[] = $file;
            }
        }

        return $files;
    }
}
