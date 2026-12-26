<?php

declare(strict_types=1);

namespace Tests\Unit\Frontend;

use PHPUnit\Framework\TestCase;

final class EchoConfigurationTest extends TestCase
{
    public function test_it_reuses_parent_echo_and_follows_page_protocol(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3).'/resources/js/echo.js');

        $this->assertIsString($source);
        // Каждый iframe игры берёт одно соединение родителя, а не открывает своё.
        $this->assertStringContainsString('window.parent.Echo || null', $source);
        $this->assertStringContainsString('window.Echo = parentEcho() || new Echo(', $source);
        // Шифрование задаёт протокол страницы (https — wss); список транспортов — как в стандартной настройке Reverb.
        $this->assertStringContainsString('forceTLS: secure', $source);
        $this->assertStringContainsString("enabledTransports: ['ws', 'wss']", $source);
    }
}
