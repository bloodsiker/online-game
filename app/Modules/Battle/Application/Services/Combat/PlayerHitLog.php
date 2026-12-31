<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\BattlePhraseBook;
use App\Modules\Battle\Application\Services\ElementalHitText;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;

/** Текст удара игрока в логе боя: фраза по оружию или заклинанию, случайный вариант, пометка стихии. */
readonly class PlayerHitLog
{
    public function __construct(
        private RandomizerInterface $random,
        private ?BattlePhraseBook $phraseBook = null,
    ) {}

    /**
     * Строка лога удара игрока: фраза по типу оружия (или заклинанию), случайный вариант.
     * Имена монстра/оружия/стрелы — в именительном падеже, переводятся для каждого зрителя.
     */
    public function line(FightHitDTO $hit, MonsterOnLocation $locMonster, int $damage = 0, int $exp = 0, bool $miss = false): string
    {
        $phrases = $this->phraseBook ?? new BattlePhraseBook($this->random);
        $isMagic = $hit->getMagicSkill() !== null;
        $key = $phrases->weaponKey($hit->getSkill()?->id, $isMagic);

        $weaponTag = match (true) {
            $isMagic => BattleLogTranslator::contentName($hit->getMagicSkill()),
            $hit->getWeapon() !== null => BattleLogTranslator::contentName($hit->getWeapon()),
            default => $hit->getWeaponName(),
        };
        $ammo = $hit->getAmmo() !== null
            ? BattleLogTranslator::contentName($hit->getAmmo())
            : BattleLogTranslator::format('Стрела');

        return BattleLogTranslator::format(
            $miss ? $phrases->playerMiss($key) : $phrases->playerHit($key, $hit->isCritical()),
            $weaponTag,
            BattleLogTranslator::contentName($locMonster->monster),
            // Пометка стихии идёт сразу за числом урона: фразы заканчиваются на «</p>», дописать после нельзя.
            $miss ? $damage : $damage.ElementalHitText::for($hit),
            $exp,
            $ammo,
        );
    }
}
