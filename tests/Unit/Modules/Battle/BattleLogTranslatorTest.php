<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\LegacyBattleLogConverter;
use Tests\TestCase;

final class BattleLogTranslatorTest extends TestCase
{
    protected function tearDown(): void
    {
        app()->setLocale('ru');
        parent::tearDown();
    }

    public function test_compact_format_renders_nested_names_for_the_viewer_locale(): void
    {
        $name = '<!--bn:'.json_encode(['ru' => 'Волк', 'uk' => 'Вовк'], JSON_UNESCAPED_UNICODE).'-->';
        $stored = BattleLogTranslator::format('<p>%s бьёт: <b>%s</b></p>', $name, 42);

        $this->assertStringNotContainsString('>', substr($stored, 4, -3), 'внутри маркера нет «>» — вложенный маркер экранирован');
        $this->assertSame('<p>Волк бьёт: <b>42</b></p>', BattleLogTranslator::render($stored));

        app()->setLocale('uk');
        $this->assertStringContainsString('Вовк', BattleLogTranslator::render($stored));
    }

    public function test_legacy_records_render_the_same_after_conversion(): void
    {
        $legacyName = '<!--battle-name:'.base64_encode(json_encode(['ru' => 'Волк', 'uk' => 'Вовк'], JSON_UNESCAPED_UNICODE)).'-->Волк<!--/battle-name-->';
        $payload = base64_encode(json_encode(['template' => '<p>%s бьёт: <b>%s</b></p>', 'parameters' => [$legacyName, 42]], JSON_UNESCAPED_UNICODE));
        $legacy = '<p>до</p><!--battle-i18n:'.substr(hash('sha256', $payload), 0, 16).':'.$payload.'--><p>Волк бьёт: <b>42</b></p><!--/battle-i18n:'.substr(hash('sha256', $payload), 0, 16).'-->';

        $compact = (new LegacyBattleLogConverter)->convert($legacy);

        $this->assertStringNotContainsString('battle-i18n', $compact);
        $this->assertLessThan(strlen($legacy), strlen($compact));
        foreach (['ru', 'uk'] as $locale) {
            app()->setLocale($locale);
            $this->assertSame(BattleLogTranslator::render($legacy), BattleLogTranslator::render($compact));
        }
    }

    public function test_plain_html_without_markers_is_returned_untouched(): void
    {
        $this->assertSame('<p>Вы закончили тренировку.</p>', BattleLogTranslator::render('<p>Вы закончили тренировку.</p>'));
        $this->assertSame('', BattleLogTranslator::render(null));
    }
}
