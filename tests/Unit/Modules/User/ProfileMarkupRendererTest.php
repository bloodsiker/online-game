<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\User;

use App\Modules\User\Application\Services\ProfileMarkupRenderer;
use PHPUnit\Framework\TestCase;

final class ProfileMarkupRendererTest extends TestCase
{
    private function render(string $text): string
    {
        return (new ProfileMarkupRenderer)->render($text);
    }

    public function test_formats_nested_tags_and_palette_colors(): void
    {
        $this->assertSame(
            '<b>жирный <i>курсив</i></b> <span style="color:#b00000">красный</span>',
            $this->render('[b]жирный [i]курсив[/i][/b] [color=red]красный[/color]'),
        );
    }

    public function test_escapes_html_and_rejects_unknown_colors(): void
    {
        $html = $this->render('<script>alert(1)</script> [color=#fff]x[/color] [color=red" onclick="x]y[/color]');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('[color=#fff]x[/color]', $html);
        $this->assertStringNotContainsString('onclick="', $html);
    }

    public function test_builds_lists_and_line_breaks(): void
    {
        $this->assertSame(
            'до<br><ul class="profile-markup-list"><li>один</li><li><u>два</u></li></ul>после',
            $this->render("до\n[*] один\n[*] [u]два[/u]\nпосле"),
        );
    }

    public function test_unclosed_tag_stays_text_and_does_not_span_lines(): void
    {
        $this->assertSame('[b]начало<br>конец[/b]', $this->render("[b]начало\nконец[/b]"));
    }

    public function test_empty_text_renders_nothing(): void
    {
        $this->assertSame('', $this->render("  \n "));
    }
}
