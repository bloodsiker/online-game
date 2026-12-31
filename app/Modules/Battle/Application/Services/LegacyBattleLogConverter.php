<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services;

/**
 * Переписывает запись лога боя из старого формата v1 (base64 + русский текст рядом) в компактный v2.
 * Результат BattleLogTranslator::render() до и после конвертации совпадает на любом языке.
 */
final class LegacyBattleLogConverter
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR;

    public function convert(string $html): string
    {
        if (! str_contains($html, '<!--battle-')) {
            return $html;
        }

        $html = preg_replace_callback(
            '/<!--battle-(name|content):([A-Za-z0-9+\/=]+)-->(.*?)<!--\/battle-\1-->/s',
            function (array $match): string {
                $translations = json_decode(base64_decode($match[2], true) ?: '', true);
                if (! is_array($translations)) {
                    return $match[0];
                }

                return '<!--b'.($match[1] === 'name' ? 'n' : 'c').':'.$this->encodeTranslations($translations).'-->';
            },
            $html,
        ) ?? $html;

        return preg_replace_callback(
            '/<!--battle-i18n:([a-f0-9]{16}):([A-Za-z0-9+\/=]+)-->(.*?)<!--\/battle-i18n:\1-->/s',
            function (array $match): string {
                $data = json_decode(base64_decode($match[2], true) ?: '', true);
                if (! is_array($data) || ! is_string($data['template'] ?? null) || ! is_array($data['parameters'] ?? null)) {
                    return $match[0];
                }

                $parameters = array_map(
                    fn ($value) => is_string($value) ? $this->convert($value) : $value,
                    array_values($data['parameters']),
                );
                $payload = $parameters === [] ? ['t' => $data['template']] : ['t' => $data['template'], 'p' => $parameters];

                return '<!--bt:'.json_encode($payload, self::JSON_FLAGS).'-->';
            },
            $html,
        ) ?? $html;
    }

    /** @param  array<string, mixed>  $translations */
    private function encodeTranslations(array $translations): string
    {
        $ru = $translations['ru'] ?? null;
        $kept = array_filter(
            $translations,
            static fn ($value, $locale): bool => $locale === 'ru' || ($value !== '' && $value !== $ru),
            ARRAY_FILTER_USE_BOTH,
        );

        return json_encode($kept === [] ? new \stdClass : $kept, self::JSON_FLAGS);
    }
}
