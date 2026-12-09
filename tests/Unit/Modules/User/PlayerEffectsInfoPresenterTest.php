<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\User;

use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Interface\Domain\Contracts\InterfaceReadRepository;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use App\Modules\User\Presentation\Services\PlayerEffectsInfoPresenter;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class PlayerEffectsInfoPresenterTest extends TestCase
{
    public function test_effect_page_renders_sanitized_description_with_clickable_items(): void
    {
        app()->setLocale('ru');
        $effect = new Effect([
            'name' => 'Последствия гибели',
            'description' => 'Пока эффект активен,&nbsp;<b style="color: rgb(224, 145, 0);"><a href="/item/info/s/882" target="_blank" onclick="handleClick()">Сфера возрождения</a></b>&nbsp;поможет вернуть опыт.',
        ]);
        $active = new PlayerActiveEffect(['player_id' => 1, 'expires_at' => now()->addMinutes(30)]);
        $active->forceFill(['id' => 1]);
        $active->setRelation('effect', $effect)
            ->setRelation('sourcePlayer', null)
            ->setRelation('sourceMagicSkill', null);
        $this->mock(InterfaceReadRepository::class)
            ->shouldReceive('getPlayerActiveEffects')->once()->with(1)
            ->andReturn(new Collection([$active]));

        $html = view('user::effects', [
            'user' => (object) ['name' => 'Игрок'],
            'effects' => app(PlayerEffectsInfoPresenter::class)->effects(1),
            'totals' => [],
        ])->render();

        self::assertStringContainsString('<b><a href="/item/info/s/882" target="_blank" rel="noopener nofollow">Сфера возрождения</a></b>', $html);
        self::assertStringNotContainsString('onclick="handleClick()"', $html);
        self::assertStringNotContainsString('&amp;nbsp;', $html);
    }
}
