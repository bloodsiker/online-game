<?php

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\PlayerRunePassiveService;
use App\Modules\Player\Application\Services\PlayerSkillService;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Reputation\Application\Services\CityGuardPerksService;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;

/**
 * Защита игрока от удара монстра: пассивки монстра (вампиризм), защитные руны («Щит», «Отражение»), блок щитом
 * с прокачкой навыка, «Магический барьер» и благословение стражи. Вызывается из MonsterAttackService на каждый удар.
 */
readonly class PlayerHitDefenses
{
    /** Потолок поглощения барьером, % от удара (даже при сумме нескольких предметов) */
    private const MANA_BARRIER_MAX_PERCENT = 60;

    /** Курс барьера: маны за 1 поглощённый урона */
    private const MANA_PER_ABSORBED_DAMAGE = 0.5;

    public function __construct(
        private MonsterLootService $monsterLootService,
        private RandomizerInterface $random,
        private PlayerRunePassiveService $runePassiveService,
        private PlayerSkillService $playerSkillService,
        private CityGuardPerksService $guardPerks,
    ) {}

    /**
     * Встроенная пассивка монстра (monsters.passive_type/passive_value) —
     * зеркало ShareItem::innate_passive_type/innate_passive_value (пассивка
     * оружия без руны, см. PlayerRunePassiveService) и игровых
     * CombatPassiveType в целом (AttackService::applyOffensiveRunePassives).
     * Одна универсальная пара колонок на любой будущий CombatPassiveType —
     * новая пассивка монстра добавляется новым case здесь, БЕЗ новой
     * колонки/миграции.
     *
     * Сейчас обработан только VAMPIRISM («Кровавый Голод»): действует от
     * каждого удара без своего шанса срабатывания, раз passive_value у
     * монстра задаёт саму величину хила, а не вероятность (в отличие от
     * рун, где есть отдельный rune-шанс на срабатывание).
     */
    public function applyPassive(
        Monster $monster,
        MonsterOnLocation $locationMonster,
        FightHitDTO $hit,
        AttackResultDTO $result,
    ): void {
        if ($monster->passive_type === null || ($monster->passive_value ?? 0) <= 0) {
            return;
        }

        match ($monster->passive_type) {
            CombatPassiveType::VAMPIRISM => $this->applyVampirism($monster, $locationMonster, $hit, $result),
            default => null, // остальные CombatPassiveType ещё не реализованы для монстров
        };
    }

    public function applyVampirism(
        Monster $monster,
        MonsterOnLocation $locationMonster,
        FightHitDTO $hit,
        AttackResultDTO $result,
    ): void {
        if ($hit->getDamage() <= 0 || $locationMonster->hp_now <= 0) {
            return;
        }

        $heal = max(1, (int) round($hit->getDamage() * $monster->passive_value / 100));
        $before = $locationMonster->hp_now;
        $locationMonster->hp_now = min($locationMonster->hp_max, $locationMonster->hp_now + $heal);
        $actualHeal = $locationMonster->hp_now - $before;

        if ($actualHeal > 0) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-debuff">🩸 Кровавый Голод восстанавливает %s %d HP!</b></p>',
                BattleLogTranslator::contentName($monster),
                $actualHeal,
            ));
        }
    }

    /**
     * Защитные пассивки рун при получении удара: «Щит» (шанс полностью
     * заблокировать атаку — тогда «Отражение» уже нечего отражать) и
     * «Отражение» (% полученного урона снимается с HP моба). Отдельно от
     * applyShieldBlockReflect() — там речь о статах предмета-щита
     * (block_chance/flat/percent), это про руны.
     */
    public function applyDefensiveRunePassives(Player $player, FightHitDTO $hit, MonsterOnLocation $locationMonster, AttackResultDTO $result): void
    {
        $passives = $this->runePassiveService->resolve($player);

        if ($passives === []) {
            return;
        }

        $shield = $this->runePassiveService->totalValue($passives, CombatPassiveType::SHIELD);
        if ($shield > 0 && $this->random->chance($shield)) {
            $hit->setDamage(0);

            $result->log(BattleLogTranslator::format('<p><b class="color-reflect">🛡 Руна полностью заблокировала атаку!</b></p>'));

            return;
        }

        $reflect = $this->runePassiveService->totalValue($passives, CombatPassiveType::REFLECT);
        if ($reflect > 0 && $hit->getDamage() > 0) {
            $reflectedDamage = max(1, (int) round($hit->getDamage() * $reflect / 100));
            $this->monsterLootService->damage($locationMonster, $reflectedDamage, $player->user_id);

            $result->log(BattleLogTranslator::format(
                '<p><b class="color-reflect">🔁 Руна отражает %d%% урона назад! %s получает %d урона!</b></p>',
                $reflect,
                BattleLogTranslator::contentName($locationMonster->monster),
                $reflectedDamage
            ));
        }
    }

    /**
     * Блок щита: если сработал (HitCalculator::applyShieldBlock), отражённый
     * урон снимается с HP моба — FightOrchestrator сам проверит hp_now<=0
     * и обработает смерть моба тем же путём, что и обычный удар игрока.
     * Заодно единственная точка, где блок засчитывается в навык щита.
     */
    public function applyShieldBlockReflect(Player $player, FightHitDTO $hit, MonsterOnLocation $locationMonster, AttackResultDTO $result): void
    {
        // До проверки отражения: блок мог сработать, но погасить 0 урона
        // (см. FightHitDTO::$blocked) — навык такой блок всё равно засчитывает
        $this->gainShieldSkill($player, $hit);

        $reflected = $hit->getReflectedDamage();

        if ($reflected <= 0) {
            return;
        }

        $this->monsterLootService->damage($locationMonster, $reflected, $player->user_id);

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-reflect">🛡 Щит заблокировал удар и отразил %d урона обратно!</b></p>',
            $reflected
        ));
    }

    /**
     * Навык щита («Владение щитом») качается ЗА УСПЕШНЫЙ БЛОК, а не за каждый
     * удар — в отличие от оружейных навыков, которые начисляются в
     * AttackService на каждом попадании игрока. Поэтому у щитов
     * share_items.skill_exp заметно выше, чем у оружия: блок срабатывает лишь
     * в части раундов (block_chance), и без компенсации навык качался бы в
     * несколько раз медленнее оружейного.
     *
     * Навык берётся с самого предмета-щита (skill_id/skill_exp), а не по
     * захардкоженному id — так же, как оружие передаёт свой навык через
     * FightHitDTO::getWeapon().
     */
    public function gainShieldSkill(Player $player, FightHitDTO $hit): void
    {
        if (! $hit->isBlocked()) {
            return;
        }

        $this->gainEquippedShieldSkill($player);
    }

    /** Опыт навыка надетого щита (skill_id/skill_exp самого предмета); без щита ничего не делает. */
    public function gainEquippedShieldSkill(Player $player): void
    {
        $shield = $this->equippedShield($player);

        if (! $shield) {
            return;
        }

        $this->playerSkillService->gainExperienceSkill($player, $shield->skill, $shield);
    }

    /** Щит может быть в любой руке — ищем предмет типа SHIELD среди обеих */
    public function equippedShield(Player $player): ?ShareItem
    {
        $equip = $player->playerEquip;

        if (! $equip) {
            return null;
        }

        foreach ([$equip->handLeft, $equip->handRight] as $item) {
            $info = $item?->itemInfo;

            if ($info && $info->type === ShareItemType::SHIELD) {
                return $info;
            }
        }

        return null;
    }

    /**
     * «Магический барьер» (стат mana_barrier щита мага): доля входящего ФИЗИЧЕСКОГО урона (после брони и блока)
     * уходит в ману вместо HP по курсу MANA_PER_ABSORBED_DAMAGE маны за 1 урона. Когда маны не хватает —
     * поглощается столько, на сколько её хватило. Магические удары барьер не гасит.
     * Уменьшает $hit в месте вызова (до списания HP), возвращает пометку для лога.
     */
    public function applyManaBarrier(Player $player, StatSheet $sheet, FightHitDTO $hit): string
    {
        $percent = min(self::MANA_BARRIER_MAX_PERCENT, $sheet->getManaBarrier());
        $damage = $hit->getDamage();
        $mana = (int) $player->mp_now;

        if ($percent <= 0 || $damage <= 1 || $mana <= 0) {
            return '';
        }

        $absorbed = min((int) floor($damage * $percent / 100), (int) floor($mana / self::MANA_PER_ABSORBED_DAMAGE));

        if ($absorbed <= 0) {
            return '';
        }

        $manaSpent = min($mana, (int) ceil($absorbed * self::MANA_PER_ABSORBED_DAMAGE));
        $player->mp_now = $mana - $manaSpent;
        $hit->setDamage($damage - $absorbed);

        // Щит мага не блокирует, но барьер — его работа: каждый поглощённый удар качает «Владение щитом».
        // Если этот же удар уже засчитан блоком (щит с блоком и барьером), опыт второй раз не даём.
        if (! $hit->isBlocked()) {
            $this->gainEquippedShieldSkill($player);
        }

        return sprintf(
            ' <span style="color:#6aa7ff">(%s)</span>',
            __('барьер поглотил :damage урона за :mana маны', ['damage' => $absorbed, 'mana' => $manaSpent]),
        );
    }

    /** Серая пометка «(броня поглотила N)» для лога удара; пусто, если броня ничего не поглотила. */
    public function armorAbsorbedText(FightHitDTO $hit): string
    {
        return $hit->getArmorAbsorbed() > 0
            ? sprintf(' <span style="color:#7a8696">(%s)</span>', __('броня поглотила :n', ['n' => $hit->getArmorAbsorbed()]))
            : '';
    }

    /** «Благословение стражи»: −% входящего урона от монстров по рангу репутации «Городская стража». */
    public function applyGuardBlessing(Player $player, FightHitDTO $hit): void
    {
        $hit->setDamage($this->guardPerks->reduceIncomingDamage((int) $player->id, $hit->getDamage()));
    }
}
