<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services;

use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Языконезависимая запись лога боя: в базу пишется шаблон и параметры, текст собирается на языке зрителя при показе.
 *
 * Формат v2 (компактный): <!--bn:{json}--> имя, <!--bc:{json}--> переводимое поле, <!--bt:{json}--> шаблон с параметрами.
 * JSON пишется как есть (без base64) с JSON_HEX_TAG — в нём нет «>», поэтому маркер однозначно заканчивается на первом «-->»,
 * а вложенные маркеры в параметрах экранированы. Русский текст рядом не дублируется — он собирается из шаблона.
 *
 * Старый формат v1 (<!--battle-i18n:…--> с base64 и русским текстом) по-прежнему читается — старые записи не переписываются.
 */
final class BattleLogTranslator
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR;

    /** Snapshot all name translations without adding database queries when a log is viewed. */
    public static function contentName(Model $model): string
    {
        return '<!--bn:'.self::encodeTranslations($model->getTranslations('name')).'-->';
    }

    /** Snapshot a translated content field in the battle log without adding read queries. */
    public static function contentText(Model $model, string $field): string
    {
        return '<!--bc:'.self::encodeTranslations($model->getTranslations($field)).'-->';
    }

    /** Store a language-neutral template with its parameters; the text is built for the viewer's locale on render. */
    public static function format(string $template, mixed ...$parameters): string
    {
        $data = $parameters === [] ? ['t' => $template] : ['t' => $template, 'p' => $parameters];

        return '<!--bt:'.json_encode($data, self::JSON_FLAGS).'-->';
    }

    /** Existing unmarked records remain untouched; marked records render for their viewer. */
    public static function render(?string $html): string
    {
        $html ??= '';
        if (! str_contains($html, '<!--b')) {
            return $html;
        }

        $html = self::renderLegacy($html);

        return preg_replace_callback('/<!--b([nct]):([^>]*)-->/', static function (array $match): string {
            $data = json_decode($match[2], true);
            if (! is_array($data)) {
                return '';
            }

            if ($match[1] !== 't') {
                return (string) ($data[app()->getLocale()] ?? $data['ru'] ?? '');
            }

            if (! is_string($data['t'] ?? null)) {
                return '';
            }

            $parameters = array_map(
                static fn ($value) => is_string($value) ? self::render($value) : $value,
                is_array($data['p'] ?? null) ? $data['p'] : [],
            );

            try {
                return sprintf(__($data['t']), ...$parameters);
            } catch (Throwable) {
                return sprintf($data['t'], ...$parameters);
            }
        }, $html) ?? $html;
    }

    /** @param  array<string, mixed>  $translations */
    private static function encodeTranslations(array $translations): string
    {
        $escaped = array_map(
            static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            $translations,
        );
        $ru = $escaped['ru'] ?? null;

        // Перевод, совпадающий с русским, не храним — при показе всё равно берётся русский.
        $escaped = array_filter(
            $escaped,
            static fn (string $value, string $locale): bool => $locale === 'ru' || ($value !== '' && $value !== $ru),
            ARRAY_FILTER_USE_BOTH,
        );

        return json_encode($escaped === [] ? new \stdClass : $escaped, self::JSON_FLAGS);
    }

    /** Формат v1 — base64 с русским текстом рядом; так записаны бои до перехода на v2. */
    private static function renderLegacy(string $html): string
    {
        if (! str_contains($html, '<!--battle-')) {
            return $html;
        }

        $html = preg_replace_callback('/<!--battle-name:([A-Za-z0-9+\/=]+)-->(.*?)<!--\/battle-name-->/s', static function (array $match): string {
            $names = json_decode(base64_decode($match[1], true) ?: '', true);
            if (! is_array($names)) {
                return $match[2];
            }

            return (string) ($names[app()->getLocale()] ?? $names['ru'] ?? $match[2]);
        }, $html) ?? $html;

        $html = preg_replace_callback('/<!--battle-content:([A-Za-z0-9+\/=]+)-->(.*?)<!--\/battle-content-->/s', static function (array $match): string {
            $translations = json_decode(base64_decode($match[1], true) ?: '', true);
            if (! is_array($translations)) {
                return $match[2];
            }

            return (string) ($translations[app()->getLocale()] ?? $translations['ru'] ?? $match[2]);
        }, $html) ?? $html;

        return preg_replace_callback(
            '/<!--battle-i18n:([a-f0-9]{16}):([A-Za-z0-9+\/=]+)-->(.*?)<!--\/battle-i18n:\1-->/s',
            static function (array $match): string {
                $data = json_decode(base64_decode($match[2], true) ?: '', true);
                if (! is_array($data) || ! is_string($data['template'] ?? null) || ! is_array($data['parameters'] ?? null)) {
                    return $match[3];
                }

                $parameters = array_map(
                    static fn ($value) => is_string($value) ? self::render($value) : $value,
                    $data['parameters'],
                );

                return sprintf(__($data['template']), ...$parameters);
            },
            $html,
        ) ?? $html;
    }
}
