<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\DropService;
use App\Modules\Battle\Application\Services\PartyBossQuestCredit;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Dungeon\Application\Services\DungeonStageService;
use App\Modules\Event\Application\Appearances\AppearanceService;
use App\Modules\Event\Application\Services\EventActivityProgressService;
use App\Modules\Event\Application\Services\WorldEventKillService;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Application\Services\QuestProgressService;
use Illuminate\Support\Facades\Storage;

/** Смерть монстра от удара игрока: снятие спавна, объявление о боссе, деньги, квесты, события, этап данжа. */
class MonsterKillHandler
{
    public function __construct(
        private readonly QuestProgressService $questService,
        private readonly EventActivityProgressService $eventActivityProgressService,
        private readonly WorldEventKillService $worldEventKillService,
        private readonly DropService $dropService,
        private readonly DungeonStageService $dungeonStageService,
        private readonly ChatService $chatService,
        private readonly RandomizerInterface $random,
        private readonly PartyBossQuestCredit $partyBossQuestCredit,
        private readonly AppearanceService $appearances,
    ) {}

    public function handle(Player $player, MonsterOnLocation $locationMonster, BattleDetail $attackedMonster, AttackResultDTO $result): void
    {
        // Юзер потрібен свіжим (нагороди пишуть гроші), але без глобального
        // каскаду player+race — ці сутності в бою вже завантажені.
        $player->loadMissing(['user' => static fn ($query) => $query->without('player')->with(['clanMembership.clan', 'profile'])]);

        $locationMonster->active = 0;
        $locationMonster->save();

        $attackedMonster->status = 0;
        $attackedMonster->save();

        $this->appearances->killed($locationMonster, (int) $attackedMonster->battle_id);

        if ($locationMonster->monster->isBoss() && $locationMonster->appearance_run_id === null) {
            $locationMonster->monster->scheduleRespawn();

            if (! $locationMonster->monster->mute_defeat_announcement) {
                // 10 вариантов объявления (chat.world_boss_defeated, _2 … _10); ключ сохраняется в сообщении,
                // поэтому все видят один и тот же вариант, каждый на своём языке.
                $variant = $this->random->between(1, 10);
                // Для героини — женские формы (chat.world_boss_defeated_f, _f_2 … _f_10).
                $prefix = $player->user->profile?->sex === 'female' ? 'chat.world_boss_defeated_f' : 'chat.world_boss_defeated';
                $announcement = new LocalizedChatMessage($variant === 1 ? $prefix : $prefix.'_'.$variant, [
                    'member' => $this->bossDefeatMemberLabel($player),
                    'boss' => new LocalizedChatMessage('chat.boss_link', [
                        'url' => route('info.monster.catalog', ['id' => (int) $locationMonster->monster_id]),
                        'name' => LocalizedChatMessage::contentName($locationMonster->monster),
                    ]),
                ]);
                $this->chatService->sendWorldBossDefeated(new LocalizedChatMessage('chat.world_boss_defeated_with_log', [
                    'announcement' => $announcement,
                    'url' => route('fight.log', ['id' => (int) $attackedMonster->battle_id], absolute: false),
                ]));
            }
        }

        MonsterActiveEffect::where('location_monster_id', $locationMonster->id)->delete();

        $this->dropService->dropMoney($player->user, $locationMonster, $result, (int) $attackedMonster->battle_id);
        $isBoss = $locationMonster->monster->isBoss();
        $questMessages = $this->questService->progressKillAndCollect($player, $locationMonster, includeClanKills: ! $isBoss);
        if ($isBoss) {
            array_push($questMessages, ...$this->partyBossQuestCredit->award(
                $player->user,
                $locationMonster,
                (int) $attackedMonster->battle_id,
            ));
        }
        foreach ($questMessages as $message) {
            $result->logSide($message);
        }
        $this->eventActivityProgressService->progressKill($player, $locationMonster);
        $eventProgress = $this->worldEventKillService->progressKill($player, $locationMonster);
        if ($eventProgress?->allowed) {
            $nextStageMessage = $eventProgress->stageAdvanced
                ? BattleLogTranslator::format(' Начался следующий этап: <b>«%s»</b>.', e($eventProgress->nextStageTitle ?? ''))
                : '';
            $result->logSide(BattleLogTranslator::format(
                '<p class="message-event"><b>Событие:</b> +%d влияния. Ваш прогресс: %d/%d.%s</p>',
                $eventProgress->influenceAwarded,
                $eventProgress->playerProgress,
                $eventProgress->playerLimit,
                $nextStageMessage,
            ));
        }

        $stageMessage = $this->dungeonStageService->handleMonsterKilled($locationMonster);
        if ($stageMessage !== null) {
            $result->logSide(sprintf('<p><b>%s</b></p>', e($stageMessage)));
        }
    }

    /** Ник + уровень + значок клана + иконка инфо - как в PlayerTradeService::memberLabel() */
    private function bossDefeatMemberLabel(Player $player): LocalizedChatMessage
    {
        $user = $player->user;
        $clan = $user->clanMembership?->clan;

        return new LocalizedChatMessage('chat.boss_defeat_member', [
            'name' => $user->name,
            'level' => $player->lvl,
            'user_id' => (int) $user->id,
            'icon' => asset('main/images/player_info.gif'),
            'clan_icon' => $clan?->icon
                ? new LocalizedChatMessage('chat.clan_icon', ['url' => Storage::disk('public')->url($clan->icon)])
                : '',
        ]);
    }
}
