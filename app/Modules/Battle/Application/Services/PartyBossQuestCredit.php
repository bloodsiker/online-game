<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services;

use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Party\Domain\Enums\PartyStatus;
use App\Modules\Party\Infrastructure\Persistence\Models\PartyMember;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Quest\Application\UseCases\AutoCompleteClanQuest;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class PartyBossQuestCredit
{
    public function __construct(
        private MonsterLootService $loot,
        private QuestProgressService $quests,
        private AutoCompleteClanQuest $autoComplete,
    ) {}

    /** @return list<string> Сообщения о прогрессе игрока, нанёсшего последний удар. */
    public function award(User $killer, MonsterOnLocation $boss, int $battleId): array
    {
        $damage = $this->loot->damageByUser($battleId, (int) $boss->id);
        $assistingIds = array_keys(array_filter($damage, static fn (array $entry): bool => $entry['damage'] > 0));
        $assistants = User::without('player')->with('clanMembership')->whereKeyNot($killer->id)
            ->whereIn('id', PartyMember::query()->select('user_id')
                ->whereIn('user_id', $assistingIds)
                ->whereHas('party', fn ($query) => $query->whereIn('status', [PartyStatus::OPEN, PartyStatus::IN_DUNGEON])))
            ->orderBy('id')->get();

        $messages = $this->quests->progressClanBossKill($killer, $boss);
        $creditedClans = $messages === [] ? [] : [$killer->clanMembership->clan_id => true];
        foreach ($assistants as $assistant) {
            $clanId = $assistant->clanMembership?->clan_id;
            if ($clanId === null || isset($creditedClans[$clanId])) {
                continue;
            }
            if ($this->quests->progressClanBossKill($assistant, $boss) === []) {
                continue;
            }

            $creditedClans[$clanId] = true;
            DB::afterCommit(fn () => $this->autoComplete->execute($assistant));
        }

        return $messages;
    }
}
