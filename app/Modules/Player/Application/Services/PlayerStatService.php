<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\Services;

use App\Modules\Battle\Domain\Enums\CombatClass;
use App\Modules\Player\Domain\DTO\StatModifier;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Domain\Services\PlayerElementSheet;
use App\Modules\Player\Domain\Services\PlayerStatFormulas;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Weather\Application\Services\WeatherService;

class PlayerStatService
{
    /** @var array<string, StatSheet> */
    private array $resolvedSheets = [];

    public function __construct(
        private readonly PlayerEquipmentLoader $equipmentLoader,
        private readonly PlayerEquipmentStatModifiers $equipmentModifiers,
        private readonly PlayerStatModifierSources $modifierSources,
    ) {}

    /**
     * Scale hp_now/mp_now proportionally when equipped passive skills change.
     * Call before and after the skill change: pass old max and new max.
     */
    public function scaleHp(Player $player, int $oldHpMax, int $newHpMax, int $oldMpMax, int $newMpMax): void
    {
        if ($oldHpMax > 0 && $oldHpMax !== $newHpMax) {
            $player->hp_now = min($newHpMax, (int) round($player->hp_now * $newHpMax / $oldHpMax));
        }

        if ($oldMpMax > 0 && $oldMpMax !== $newMpMax) {
            $player->mp_now = min($newMpMax, (int) round($player->mp_now * $newMpMax / $oldMpMax));
        }

        $player->save();
    }

    /**
     * Build a fully resolved StatSheet for a player,
     * applying equipment, passive skills and buffs.
     */
    public function resolve(Player $player): StatSheet
    {
        $cacheKey = $this->cacheKey($player);
        if (isset($this->resolvedSheets[$cacheKey])) {
            return $this->resolvedSheets[$cacheKey];
        }

        $this->equipmentLoader->load($player);

        $modifiers = [
            ...$this->equipmentModifiers->collect($player),
            ...$this->modifierSources->collect($player),
        ];

        return $this->resolvedSheets[$cacheKey] = $this->buildSheet($player, $modifiers);
    }

    /** Уже посчитанный в этом запросе лист статов — без обращений к БД; null, если ещё не считали. */
    public function cachedSheet(Player $player): ?StatSheet
    {
        return $this->resolvedSheets[$this->cacheKey($player)] ?? null;
    }

    public function invalidate(Player|int|null $player = null): void
    {
        if ($player === null) {
            $this->resolvedSheets = [];

            return;
        }

        $cacheKey = $player instanceof Player
            ? $this->cacheKey($player)
            : 'player:'.$player;

        unset($this->resolvedSheets[$cacheKey]);
    }

    private function cacheKey(Player $player): string
    {
        return $player->getKey() !== null
            ? 'player:'.$player->getKey()
            : 'object:'.spl_object_id($player);
    }

    // -------------------------------------------------------------------------
    // Sheet assembly
    // -------------------------------------------------------------------------

    /**
     * Двухпроходный расчёт: сначала итоговые первичные статы (с учётом
     * модификаторов шмота/баффов), затем производные — уворот/крит/броня/
     * критурон/бонус урона считаются уже от итоговых первичных. Иначе
     * «+ловкость» на предмете не давала уворота.
     */
    private function buildSheet(Player $player, array $modifiers): StatSheet
    {
        // ── Проход 1: первичные статы ────────────────────────────────────────
        $primaryBase = [
            'strength' => (float) floor($player->strength),
            'intuition' => (float) floor($player->intuition),
            'agility' => (float) floor($player->agility),
            'wisdom' => (float) floor($player->wisdom),
            'intelligence' => (float) floor($player->intelligence),
            'endurance' => (float) floor($player->endurance),
        ];

        $sourceModifiers = $modifiers;
        $primary = $this->applyModifiers($primaryBase, $modifiers);

        // ── Проход 2: производные от итоговых первичных ─────────────────────
        $makeDerived = fn (array $primary): array => [
            'dodge' => (float) max(0, ($primary['agility'] - 1) * PlayerStatFormulas::DODGE_PER_AGILITY),
            'critical' => (float) max(0, ($primary['intuition'] - 1) * PlayerStatFormulas::CRITICAL_PER_INT),
            'armor' => (float) max(0, ($primary['strength'] - 1) * PlayerStatFormulas::ARMOR_PER_STR),
            'magic_resistance' => (float) max(0, ($primary['wisdom'] - 1) * PlayerStatFormulas::MAGIC_RESIST_PER_WIS),
            // Как и броня от силы — от итоговой выносливости (с учётом шмота/баффов),
            // а не от «сырого» hp_max: иначе +выносливость с предмета не давала бы HP.
            'hp_max' => (float) (PlayerStatFormulas::DEFAULT_HP
                + PlayerStatFormulas::HP_PER_LEVEL * (max(1, (int) $player->lvl) - 1)
                + PlayerStatFormulas::HP_PER_ENDURANCE * max(0, $primary['endurance'] - 1)),
            // Как и HP от выносливости — мана от итоговой мудрости (шмот/артефакты/баффы), а не от «сырого» mp_max:
            // иначе +мудрость с предмета не давала бы ману (росла только магическая защита).
            'mp_max' => (float) (PlayerStatFormulas::DEFAULT_MP
                + PlayerStatFormulas::MP_PER_MUD * max(0, $primary['wisdom'] - 1)),
            'left_min_dmg' => (float) $player->min_dmg,
            'left_max_dmg' => (float) $player->max_dmg,
            'right_min_dmg' => (float) $player->min_dmg,
            'right_max_dmg' => (float) $player->max_dmg,
            'magic_attack' => 0.0,
            // Процентный бонус к итоговой magicPower — база 0, даёт только пассивка «Сила заклинаний», см. MagicHitCalculator
            'magic_damage_percent' => 0.0,
            // Как и блок щитом — целиком с экипировки (фолиант), базы своей нет
            'magic_critical' => 0.0,
            // Критурон растёт от итоговой интуиции: у каждой первичной статы двойная ценность
            'crit_damage' => PlayerStatFormulas::CRIT_DAMAGE_BASE
                + PlayerStatFormulas::critDamageBonus((float) $primary['intuition'], max(1, (int) $player->lvl)),
            // Магический критурон — целиком с экипировки, без бонуса от Интуиции
            // (чтобы «чистому магу» Интуиция не была обязательной статой).
            'magic_crit_damage' => (float) PlayerStatFormulas::CRIT_DAMAGE_BASE,
            // Блок щитом — целиком от предметов (щит), базы своей нет
            'block_chance' => 0.0,
            'block_flat' => 0.0,
            'block_percent' => 0.0,
            // Магический барьер — целиком от предметов (щит мага): % физического урона, уходящий в ману
            'mana_barrier' => 0.0,
            // Меткость и стойкость к критам — только с экипировки
            'accuracy' => 0.0,
            'crit_resist' => 0.0,
        ];
        $derivedBase = $makeDerived($primary);

        // Сила усиливает урон оружия процентом — от итоговой силы, с мягким потолком
        $strengthDmgPct = PlayerStatFormulas::strengthDamagePercent(
            (float) $primary['strength'],
            max(1, (int) $player->lvl),
        );
        foreach (['left_min_dmg', 'left_max_dmg', 'right_min_dmg', 'right_max_dmg'] as $dmgStat) {
            $modifiers[] = new StatModifier(stat: $dmgStat, value: $strengthDmgPct, isPercent: true, source: 'strength');
        }

        $computed = $primary + $this->applyModifiers($derivedBase, $modifiers);

        // Тот же расчёт, но без отрицательных модификаторов (дебаффов вроде
        // Страха/Разрыва брони/Слабости) — разница с $computed даёт точную
        // «на сколько единиц дебафф занижает характеристику» для UI
        // (resources/views/player/index.blade.php, карточки характеристик).
        $positiveOnlyModifiers = array_values(array_filter($modifiers, fn (StatModifier $m) => $m->value >= 0));
        $primaryWithoutDebuffs = $this->applyModifiers($primaryBase, $positiveOnlyModifiers);
        $computedWithoutDebuffs = $primaryWithoutDebuffs + $this->applyModifiers($makeDerived($primaryWithoutDebuffs), $positiveOnlyModifiers);

        $debuffReduction = [];
        foreach ($computedWithoutDebuffs as $stat => $valueWithoutDebuffs) {
            $reduction = $valueWithoutDebuffs - $computed[$stat];
            if ($reduction > 0) {
                $debuffReduction[$stat] = $reduction;
            }
        }

        // Тот же расчёт без временных баффов (эликсиры, заклинания-эффекты) —
        // разница с $computed показывает в UI «(+X)» рядом с характеристикой.
        $isTemporaryBuff = static fn (StatModifier $m): bool => $m->value > 0
            && (str_starts_with($m->source, 'buff:') || str_starts_with($m->source, 'active_effect:'));
        $buffBonus = [];
        if (array_filter($sourceModifiers, $isTemporaryBuff) !== []) {
            $modifiersWithoutBuffs = array_values(array_filter($sourceModifiers, static fn (StatModifier $m): bool => ! $isTemporaryBuff($m)));
            $primaryWithoutBuffs = $this->applyModifiers($primaryBase, $modifiersWithoutBuffs);
            $strengthPctWithoutBuffs = PlayerStatFormulas::strengthDamagePercent(
                (float) $primaryWithoutBuffs['strength'],
                max(1, (int) $player->lvl),
            );
            foreach (['left_min_dmg', 'left_max_dmg', 'right_min_dmg', 'right_max_dmg'] as $dmgStat) {
                $modifiersWithoutBuffs[] = new StatModifier(stat: $dmgStat, value: $strengthPctWithoutBuffs, isPercent: true, source: 'strength');
            }
            $computedWithoutBuffs = $primaryWithoutBuffs + $this->applyModifiers($makeDerived($primaryWithoutBuffs), $modifiersWithoutBuffs);
            foreach ($computedWithoutBuffs as $stat => $valueWithoutBuffs) {
                $bonus = $computed[$stat] - $valueWithoutBuffs;
                if ($bonus > 0) {
                    $buffBonus[$stat] = $bonus;
                }
            }
        }

        $sheet = new StatSheet;
        $sheet->modifiers = $modifiers;
        $sheet->debuffReduction = $debuffReduction;
        $sheet->buffBonus = $buffBonus;
        $sheet->freeStats = $player->free_stats;
        $sheet->strength = $computed['strength'];
        $sheet->intuition = $computed['intuition'];
        $sheet->agility = $computed['agility'];
        $sheet->baseStrength = (int) $primaryBase['strength'];
        $sheet->baseAgility = (int) $primaryBase['agility'];
        $sheet->baseIntuition = (int) $primaryBase['intuition'];
        $sheet->wisdom = $computed['wisdom'];
        $sheet->intelligence = $computed['intelligence'];
        $sheet->endurance = $computed['endurance'];
        $sheet->dodge = $computed['dodge'];
        $sheet->critical = $computed['critical'];
        $sheet->armor = $computed['armor'];
        // «Пробивание брони» руны/оружия — не стат, а доля брони цели, которую игнорируют удары (HitCalculator)
        $sheet->armorPierce = min(0.9, app(PlayerRunePassiveService::class)->totalValue(
            app(PlayerRunePassiveService::class)->resolve($player),
            CombatPassiveType::ARMOR_PIERCE,
        ) / 100);
        $sheet->magicResistance = $computed['magic_resistance'];
        $sheet->hpMax = $computed['hp_max'];
        $sheet->mpMax = $computed['mp_max'];
        $sheet->leftMinDmg = $computed['left_min_dmg'];
        $sheet->leftMaxDmg = $computed['left_max_dmg'];
        $sheet->rightMinDmg = $computed['right_min_dmg'];
        $sheet->rightMaxDmg = $computed['right_max_dmg'];
        $sheet->magicAttack = $computed['magic_attack'];
        $sheet->magicDamagePercent = $computed['magic_damage_percent'];
        $sheet->magicCritical = $computed['magic_critical'];
        $sheet->critDamage = $computed['crit_damage'];
        $sheet->magicCritDamage = $computed['magic_crit_damage'];
        $sheet->blockChance = $computed['block_chance'];
        $sheet->blockFlat = $computed['block_flat'];
        $sheet->blockPercent = $computed['block_percent'];
        $sheet->manaBarrier = (int) $computed['mana_barrier'];
        $sheet->accuracy = max(0, (int) $computed['accuracy']);
        $sheet->critResist = min(PlayerStatFormulas::CRIT_RESIST_CAP, max(0, (int) $computed['crit_resist']));
        $sheet->level = max(1, (int) $player->lvl);
        $sheet->combatClass = $this->determineCombatClass($player);
        $sheet->weatherChanceFactor = $player->user_id !== null
            ? app(WeatherService::class)->combatChanceFactor((int) $player->user_id)
            : 1.0;
        $this->applyElements($player, $sheet);

        return $sheet;
    }

    /**
     * base + flat модификаторы, затем процентные: floor((base+flat)×(1+pct/100)).
     *
     * @param  array<string, float>  $base
     * @param  StatModifier[]  $modifiers
     * @return array<string, int>
     */
    private function applyModifiers(array $base, array $modifiers): array
    {
        $flat = array_fill_keys(array_keys($base), 0.0);
        $percent = array_fill_keys(array_keys($base), 0.0);

        foreach ($modifiers as $m) {
            if (! array_key_exists($m->stat, $base)) {
                continue;
            }
            if ($m->isPercent) {
                $percent[$m->stat] += $m->value;
            } else {
                $flat[$m->stat] += $m->value;
            }
        }

        $computed = [];
        foreach ($base as $stat => $baseVal) {
            $computed[$stat] = max(0, (int) floor(($baseVal + $flat[$stat]) * (1 + $percent[$stat] / 100)));
        }

        return $computed;
    }

    /** Стихия атаки по рукам и сопротивления из надетых вещей — см. PlayerElementSheet. */
    private function applyElements(Player $player, StatSheet $sheet): void
    {
        $equip = $this->equipmentLoader->load($player);
        if (! $equip) {
            return;
        }

        (new PlayerElementSheet)->apply($sheet, $equip->handLeft, $equip->handRight, [
            $equip->helmetSlot, $equip->shoulderSlot, $equip->forearmSlot,
            $equip->armorSlot, $equip->leggingSlot, $equip->chainArmorSlot,
            $equip->cloakSlot, $equip->shoesSlot,
        ]);
    }

    /**
     * Класс определяется доминирующей базовой характеристикой:
     * str → Танк, agil → Уворот, int (интуиция) → Крит.
     */
    private function determineCombatClass(Player $player): CombatClass
    {
        return $player->getCombatClass();
    }
}
