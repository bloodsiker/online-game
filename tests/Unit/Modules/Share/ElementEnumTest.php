<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Share;

use App\Modules\Share\Domain\Enums\Element;
use Tests\TestCase;

final class ElementEnumTest extends TestCase
{
    public function test_six_elements_with_labels_and_colors(): void
    {
        $this->assertSame(['fire', 'water', 'earth', 'air', 'dark', 'light'], array_column(Element::cases(), 'value'));
        foreach (Element::cases() as $element) {
            $this->assertNotSame('', $element->label());
            $this->assertNotSame('', $element->damageLabel());
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $element->color());
        }
    }
}
