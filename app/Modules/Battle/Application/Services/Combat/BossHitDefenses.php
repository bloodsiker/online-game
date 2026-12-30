<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\Combat\Boss\BossShieldService;
use App\Modules\Battle\Application\Services\Combat\Boss\BossSummonBarrierService;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;

/** Защиты босса от удара игрока — состояния механик боя из battle.boss_metadata. */
class BossHitDefenses
{
    public function __construct(
        private readonly BossShieldService $shieldService,
        private readonly BossSummonBarrierService $summonBarrier,
    ) {}

    /**
     * Захист боса від одного удару гравця (бойові механіки з battle.boss_metadata), по черзі:
     * телепорт → імунітет → підвищення захисту → конвертація в лікування → щит → відбиття.
     * Повертає урон, що дійшов до HP боса (0 — заблоковано), або null — урон сконвертовано в лікування.
     */
    public function apply(
        Battle $battle,
        MonsterOnLocation $locMonster,
        Player $player,
        FightHitDTO $hit,
        int $damage,
        AttackResultDTO $result,
    ): ?int {
        // Телепортація - удар не долетає взагалі, ще до розрахунку імунітету/щита
        if ($this->checkTeleportDodge($battle, $locMonster, $result)) {
            return 0;
        }

        // Барьер призванных миньонов (Пепельные урны): пока они живы, босс неуязвим
        if ($this->summonBarrier->isActive($battle)) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-immunity">🕯️ %s окутан барьером призванных существ — урон не проходит! Уничтожьте их.</b></p>',
                BattleLogTranslator::contentName($locMonster->monster),
            ));

            return 0;
        }

        $damage = $this->checkImmunity($battle, $damage, $hit, $result);
        if ($damage <= 0) {
            return 0;
        }

        // Тимчасове підвищення захисту (BuffSelfMechanic)
        $damage = $this->applyDefenseBuff($battle, $damage, $result);
        if ($damage <= 0) {
            return 0;
        }

        // Конвертація урону в лікування (ПЕРЕД щитом!)
        if ($this->checkDamageToHeal($battle, $damage, $locMonster, $result)) {
            return null;
        }

        if ($this->shieldService->hasActiveShield($battle)) {
            $damage = $this->shieldService->damageShield($battle, $damage, $result);
            if ($damage <= 0) {
                return 0;
            }
        }

        $this->reflectDamage($battle, $damage, $player, $result);

        return $damage;
    }

    /**
     * Проверка конвертации урона в лечение
     * Возвращает true, если урон был преобразован
     */
    private function checkDamageToHeal(
        Battle $battle,
        int $damage,
        MonsterOnLocation $locMonster,
        AttackResultDTO $result
    ): bool {
        $metadata = $battle->boss_metadata ?? [];
        $damageToHeal = $metadata['damage_to_heal'] ?? null;

        if (! $damageToHeal) {
            return false;
        }

        // Перевірка чи не закінчилася дія
        if ($damageToHeal['expires_at_turn'] < $battle->rounds) {
            unset($metadata['damage_to_heal']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            $result->log(BattleLogTranslator::format(
                '<p class="color-info">💉 Конвертация урона в лечение закончилась!</p>'
            ));

            return false;
        }

        // Розраховуємо кількість лікування
        $conversionPercent = $damageToHeal['conversion_percent'];
        $healAmount = (int) (($damage * $conversionPercent) / 100);

        // Застосовуємо обмеження максимального лікування за хіт
        if ($damageToHeal['max_heal_per_hit']) {
            $healAmount = min($healAmount, $damageToHeal['max_heal_per_hit']);
        }

        // Лікуємо боса
        $oldHp = $locMonster->hp_now;
        $maxHp = $locMonster->monster->hp;
        $locMonster->hp_now = min($maxHp, $locMonster->hp_now + $healAmount);
        $actualHeal = $locMonster->hp_now - $oldHp;

        // Оновлюємо статистику
        $damageToHeal['total_healed'] += $actualHeal;
        $damageToHeal['hits_converted']++;
        $metadata['damage_to_heal'] = $damageToHeal;
        $battle->boss_metadata = $metadata;
        $battle->save();

        // Логування
        if ($conversionPercent === 100) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-damage-to-heal">💉 Ваш урон (%d) превращён в лечение! Босс восстановил %d HP!</b></p>',
                $damage,
                $actualHeal
            ));
        } else {
            $convertedDamage = (int) (($damage * $conversionPercent) / 100);
            $normalDamage = $damage - $convertedDamage;

            $result->log(BattleLogTranslator::format(
                '<p><b class="color-damage-to-heal">💉 %d%% вашего урона (%d из %d) превращено в лечение! Босс восстановил %d HP!</b></p>',
                $conversionPercent,
                $convertedDamage,
                $damage,
                $actualHeal
            ));

            // Якщо конвертація неповна - повертаємо false щоб залишковий урон пройшов
            if ($conversionPercent < 100) {
                return false;
            }
        }

        return true;
    }

    /**
     * Перевірка імунітету боса
     */
    private function checkImmunity(
        Battle $battle,
        int $damage,
        FightHitDTO $hit,
        AttackResultDTO $result
    ): int {
        $metadata = $battle->boss_metadata ?? [];
        $immunity = $metadata['immunity'] ?? null;

        if (! $immunity) {
            return $damage;
        }

        if ($immunity['expires_at_turn'] < $battle->rounds) {
            unset($metadata['immunity']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return $damage;
        }

        $immunityType = $immunity['type'];
        $attackType = $hit->getWeapon() ? 'physical' : 'magic';

        $isImmune = match ($immunityType) {
            'all' => true,
            'physical' => $attackType === 'physical',
            'magic' => $attackType === 'magic',
            default => false,
        };

        if ($isImmune) {
            $immunity['blocked_damage'] += $damage;
            $metadata['immunity'] = $immunity;
            $battle->boss_metadata = $metadata;
            $battle->save();

            $result->log(BattleLogTranslator::format(
                '<p><b class="color-immunity">✨ Босс иммунен к этому типу урона! (%d урон заблокирован)</b></p>',
                $damage
            ));

            return 0;
        }

        return $damage;
    }

    /**
     * Перевірка телепортації боса (TeleportMechanic) - поки діє, будь-який
     * удар гравця проходить мимо, ще до розрахунку урону/імунітету/щита.
     */
    private function checkTeleportDodge(
        Battle $battle,
        MonsterOnLocation $locMonster,
        AttackResultDTO $result
    ): bool {
        $metadata = $battle->boss_metadata ?? [];
        $teleport = $metadata['teleport_dodge'] ?? null;

        if (! $teleport) {
            return false;
        }

        if ($teleport['expires_at_turn'] < $battle->rounds) {
            unset($metadata['teleport_dodge']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return false;
        }

        $result->log(BattleLogTranslator::format(
            '<p>Вы атакуете, но %s уже исчез в вихре — удар проходит мимо!</p>',
            BattleLogTranslator::contentName($locMonster->monster)
        ));

        return true;
    }

    /**
     * Тимчасовий захист боса (BuffSelfMechanic) - гасить % вхідного урону,
     * доки не закінчиться duration_turns.
     */
    private function applyDefenseBuff(
        Battle $battle,
        int $damage,
        AttackResultDTO $result
    ): int {
        $metadata = $battle->boss_metadata ?? [];
        $buff = $metadata['defense_buff'] ?? null;

        if (! $buff) {
            return $damage;
        }

        if ($buff['expires_at_turn'] < $battle->rounds) {
            unset($metadata['defense_buff']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return $damage;
        }

        $reduced = (int) round($damage * (1 - $buff['percent'] / 100));
        $blocked = $damage - $reduced;

        if ($blocked > 0) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-buff">⬆️ Усиленная защита блокирует %d урона!</b></p>',
                $blocked
            ));
        }

        return max(0, $reduced);
    }

    /**
     * Відбиття урону назад гравцю
     */
    private function reflectDamage(
        Battle $battle,
        int $damage,
        Player $player,
        AttackResultDTO $result
    ): void {
        $metadata = $battle->boss_metadata ?? [];
        $reflect = $metadata['reflect_damage'] ?? null;

        if (! $reflect) {
            return;
        }

        if ($reflect['expires_at_turn'] < $battle->rounds) {
            unset($metadata['reflect_damage']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return;
        }

        $reflectedDamage = (int) (($damage * $reflect['percent']) / 100);
        $actualReflected = max(1, $reflectedDamage);

        $player->hp_now = max(0, $player->hp_now - $actualReflected);

        $reflect['total_reflected'] += $actualReflected;
        $metadata['reflect_damage'] = $reflect;
        $battle->boss_metadata = $metadata;
        $battle->save();

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-reflect">🔁 %d%% урона отражено назад! Вы получили %d урона!</b></p>',
            $reflect['percent'],
            $actualReflected
        ));
    }
}
