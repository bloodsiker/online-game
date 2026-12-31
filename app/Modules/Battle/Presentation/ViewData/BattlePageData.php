<?php

declare(strict_types=1);

namespace App\Modules\Battle\Presentation\ViewData;

use App\Modules\Battle\Application\DTOs\FightDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\TrainingDummyService;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRound;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Domain\Settings\HotkeyActions;

final class BattlePageData
{
    /** @var array<int, list<array<string, mixed>>>|null активные эффекты монстров боя по location_monster_id */
    private ?array $monsterEffects = null;

    /** Настройка игрока battle_monster_images: false — картинки монстров в бою не отдаём. */
    private bool $showMonsterImages = true;

    public function __construct(
        private readonly GameSettingsService $settings,
        private readonly PlayerStatService $statService,
        private readonly TrainingDummyService $training,
    ) {}

    public function battle(
        Battle $battle,
        Player $player,
        StatSheet $stats,
        ?BattleDetail $target = null,
        ?BattleRound $round = null,
        ?FightDTO $result = null,
        ?Structure $lair = null,
        ?int $hitsLeft = null,
    ): array {
        $this->showMonsterImages = $this->monsterImagesEnabled(userId: (int) $player->user_id);
        $dead = $result?->isPlayerDead() ?? false;
        $active = ! $dead && $battle->status->isActive();
        // Эффекты видны только в активном бою (противники и цель) — после смерти или завершения не читаем.
        $this->monsterEffects = $active ? $this->loadMonsterEffects($battle) : [];
        $targetMonster = $active ? $this->monster($target?->locationMonster) : null;
        $location = route('location');
        $exitUrl = $lair && ! $dead ? route('clan_boss', $lair->id) : $location;
        $playerState = [
            'hp' => ['current' => (int) $player->hp_now, 'max' => (int) $stats->getHpMax()],
            'mp' => ['current' => (int) $player->mp_now, 'max' => (int) $stats->getMpMax()],
            'experience' => (float) $player->getPercentExp(),
            'lvl' => (int) $player->lvl,
            'money' => (int) $player->user->money,
            'diamond' => (int) $player->user->diamond,
        ];

        if ($result) {
            $playerState['appliedEffects'] = $result->getPlayerEffects();
        }
        if ($targetMonster) {
            $playerState['arrowCount'] = $this->arrowCount($player);
        }

        return [
            'id' => $battle->id,
            'active' => $active,
            'dead' => $dead,
            'nextRound' => $battle->rounds + 1,
            'target' => $targetMonster,
            'round' => $round ? [
                'number' => $round->round_number,
                'monster' => $this->monster($dead ? $result->getAttackedMonster()?->locationMonster : $round->locationMonster),
                'html' => BattleLogTranslator::render($round->fullAction()).BattleLogTranslator::render($result?->getSideLog()),
            ] : null,
            'player' => $playerState,
            'currentLocation' => $dead ? $player->user->currentLocation?->name : null,
            'currentLocationId' => $dead ? $player->user->location_id : null,
            'enemies' => $active ? $this->enemies($battle, $targetMonster['id'] ?? null) : [],
            'allies' => $active ? $this->allies($battle, (int) $player->user_id, $player, $playerState) : [],
            'spells' => $targetMonster ? $this->spells($player, $target->locationMonster->monster->isTrainingDummy()) : [],
            'hitsLeft' => $hitsLeft,
            'trainingHtml' => $active && $battle->detailsWithMonsters->contains(
                static fn (BattleDetail $detail): bool => $detail->locationMonster?->monster?->isTrainingDummy() ?? false,
            ) ? $this->training->summaryTable($battle, $player) : '',
            'message' => session('message'),
            'urls' => [
                'page' => route($lair ? 'fight.clan-boss' : 'fight', $battle->id),
                'state' => route('fight.state', $battle->id),
                'attack' => $targetMonster ? route($lair ? 'fight.clan-boss.attack' : 'fight.attack', [
                    'id' => $battle->id,
                    'monsterId' => $targetMonster['id'],
                    'action' => '__ACTION__',
                ]) : null,
                'flee' => $active && ! $lair ? route('fight.run-away', $battle->id) : null,
                'leave' => $active && $lair && $targetMonster ? route('fight.leave-clan-boss', $battle->id) : null,
                'log' => route('fight.log', $battle->id),
                'exit' => $exitUrl,
            ],
            'exitLabel' => $dead ? __('Описание местности') : ($lair ? __('Вернуться к походу') : __('Сражение завершено... Далее')),
            'noTargetLabel' => $lair ? __('Босс побеждён. Вернуться к походу.') : __('Бой завершён... Далее'),
        ];
    }

    private function arrowCount(Player $player): ?int
    {
        $equipment = $player->playerEquip;
        foreach ([$equipment?->handLeft, $equipment?->handRight] as $weapon) {
            if ($weapon?->itemInfo?->type === ShareItemType::WEAPON
                && $weapon->itemInfo->skill_id === Skill::SKILL_BOW_ID) {
                return $equipment->quiver === null
                    ? 0
                    : (int) $equipment->quiverSlot()->value('quiver_arrow_count');
            }
        }

        return null;
    }

    /**
     * Лёгкое состояние для realtime-обновления у других участников: только HP и эффекты.
     * Без расчёта статов, заклинаний, настроек и выбора цели — это делает полная страница.
     */
    public function state(Battle $battle, int $userId): array
    {
        $active = $battle->status->isActive();
        $this->showMonsterImages = $this->monsterImagesEnabled(userId: $userId);
        $this->monsterEffects = $active ? $this->loadMonsterEffects($battle) : [];

        return [
            'id' => $battle->id,
            'active' => $active,
            'enemies' => $active ? $this->enemies($battle) : [],
            'allies' => $active ? $this->allies($battle, $userId) : [],
        ];
    }

    public function escaped(bool $trainingEnded, string $message): array
    {
        return [
            'active' => false,
            'escaped' => true,
            'message' => $trainingEnded ? __('Вы закончили тренировку.') : __($message),
            'urls' => ['exit' => route('location')],
            'exitLabel' => $trainingEnded ? __('Далее') : __('Сражение завершено... Далее'),
        ];
    }

    private function monsterImagesEnabled(int $userId): bool
    {
        return $userId <= 0 || (bool) ($this->settings->get($userId)['battle_monster_images'] ?? true);
    }

    private function monster(?MonsterOnLocation $instance): ?array
    {
        if (! $instance?->monster) {
            return null;
        }

        return [
            'id' => $instance->id,
            'name' => $instance->monster->name,
            'level' => $instance->monster->lvl,
            'image' => $this->showMonsterImages ? ($instance->monster->thumbnail ?: $instance->monster->image) : null,
            'url' => route('info.monster', $instance->id),
            'hp' => ['current' => $instance->hp_now, 'max' => $instance->hp_max],
            'effects' => $this->monsterEffects[$instance->id] ?? [],
        ];
    }

    /**
     * Положительные и отрицательные эффекты на монстрах боя: иконка, тип и сколько секунд осталось.
     *
     * @return array<int, list<array<string, mixed>>>
     */
    private function loadMonsterEffects(Battle $battle): array
    {
        $monsterIds = $battle->detailsWithMonsters->pluck('location_monster_id')->filter()->unique()->values();
        if ($monsterIds->isEmpty()) {
            return [];
        }

        $now = now();

        return MonsterActiveEffect::query()
            ->with('effect:id,name,description,image,type')
            ->whereIn('location_monster_id', $monsterIds)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->orderBy('id')
            ->get()
            ->filter(fn (MonsterActiveEffect $active): bool => $active->effect !== null || $active->type !== null)
            ->groupBy('location_monster_id')
            ->map(fn ($group) => $group->map(fn (MonsterActiveEffect $active): array => [
                'id' => $active->id,
                // Эффекты механик босса (например, оглушение) бывают без записи в effects — тогда берём тип.
                'name' => $active->effect ? (string) $active->effect->name : __((string) $active->type?->label()),
                // HTML из админки — как в тултипе эффектов героя.
                'description' => $active->effect?->description ? (string) $active->effect->description : null,
                'image' => $active->effect?->image,
                'emoji' => $active->type?->emoji(),
                'positive' => $active->effect
                    ? $active->effect->type === 'buff'
                    : ($active->type?->isHoT() || $active->type === ActiveEffectType::EXP_BOOST),
                'stacks' => max(1, (int) $active->stacks),
                'remaining' => $active->expires_at ? max(0, (int) $now->diffInSeconds($active->expires_at, false)) : null,
            ])->values()->all())
            ->all();
    }

    private function enemies(Battle $battle, ?int $targetId = null): array
    {
        return $battle->detailsWithMonsters
            ->filter(fn (BattleDetail $detail) => $detail->status->isLife() && $detail->locationMonster?->hp_now > 0)
            ->sortByDesc(fn (BattleDetail $detail) => $detail->location_monster_id === $targetId)
            ->map(fn (BattleDetail $detail) => $this->monster($detail->locationMonster))
            ->filter()->values()->all();
    }

    private function allies(Battle $battle, int $userId, ?Player $player = null, ?array $state = null): array
    {
        return $battle->detailsWithUsers->map(function (BattleDetail $detail) use ($userId, $player, $state) {
            $user = $detail->user;
            $isMe = $user?->id === $userId;
            $ally = $isMe && $player ? $player : $user?->player;
            if (! $ally) {
                return null;
            }

            $sheet = $isMe && $state ? null : $this->statService->resolve($ally);

            return [
                'id' => $user->id,
                'me' => $isMe,
                'name' => $user->name,
                'level' => $ally->lvl,
                'time' => $detail->updated_at?->format('H:i:s'),
                'url' => route('info.user', $user->id),
                'hp' => $sheet === null ? $state['hp'] : ['current' => $ally->hp_now, 'max' => $sheet->getHpMax()],
                'mp' => $sheet === null ? $state['mp'] : ['current' => $ally->mp_now, 'max' => $sheet->getMpMax()],
            ];
        })->filter()->values()->all();
    }

    private function spells(Player $player, bool $waiveManaCost): array
    {
        $spells = $player->activeMagicSkills;
        if ($spells->isEmpty()) {
            return [];
        }

        $hotkeys = HotkeyActions::normalizeMagic($this->settings->get((int) $player->user_id)['magic_hotkeys'] ?? []);

        return $spells->map(fn ($skill) => [
            'id' => $skill->id,
            'name' => $skill->name,
            'mana' => $waiveManaCost ? 0 : $skill->mana_cost,
            'key' => isset($hotkeys[$skill->id]) ? HotkeyActions::label($hotkeys[$skill->id]) : null,
        ])->values()->all();
    }
}
