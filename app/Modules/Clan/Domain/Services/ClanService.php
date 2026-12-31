<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Services;

use App\Modules\Clan\Domain\Enums\ClanLogAction;
use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Clan\Domain\Models\ClanRole;
use App\Modules\Clan\Domain\Repositories\ClanRepositoryInterface;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

readonly class ClanService
{
    public function __construct(
        private ClanRepositoryInterface $clanRepository,
        private ClanLogService $clanLogService,
        private ClanActionTransaction $actions,
        private ClanSkillService $skills,
    ) {}

    public function create(User $user, string $name, UploadedFile $icon): Clan
    {
        $iconPath = $icon->store('clan_icons', 'public');

        try {
            return DB::transaction(function () use ($user, $name, $iconPath): Clan {
                $user = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
                if (ClanMember::where('user_id', $user->id)->exists()) {
                    throw new \RuntimeException('Вы уже состоите в клане.');
                }
                if ((int) $user->location_id !== 29) {
                    throw new \RuntimeException(__('clan.directory.location_required'));
                }
                $clan = $this->clanRepository->create([
                    'name' => $name,
                    'owner_id' => $user->id,
                    'icon' => $iconPath,
                    'tax_paid_until' => now()->addMonthNoOverflow(),
                ]);

                $leaderRole = ClanRole::create([
                    'clan_id' => $clan->id,
                    'name' => 'Глава клана',
                    'permissions' => ClanPermission::allBits(),
                    'is_leader' => true,
                    'is_default' => true,
                ]);

                foreach (['Офицер', 'Рядовой', 'Новичок'] as $roleName) {
                    ClanRole::create([
                        'clan_id' => $clan->id,
                        'name' => $roleName,
                        'permissions' => ClanPermission::CHAT->bit(),
                        'is_leader' => false,
                        'is_default' => true,
                    ]);
                }

                $member = new ClanMember;
                $member->clan_id = $clan->id;
                $member->user_id = $user->id;
                $member->role_id = $leaderRole->id;
                $member->save();

                $this->log($clan->id, $user->id, ClanLogAction::CLAN_CREATED, "Клан «{$name}» создан игроком {$user->name}");

                return $clan;
            }, attempts: 3);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($iconPath);
            throw $exception;
        }
    }

    /**
     * @throws \RuntimeException
     */
    public function leaveClan(User $user): void
    {
        $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user): void {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);
            $this->leaveClanLocked($actor);
            $this->removeSkills($actor, $clan);
        });
    }

    private function leaveClanLocked(User $user): void
    {
        $membership = $user->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if ($membership->role->is_leader) {
            throw new \RuntimeException('Глава клана не может покинуть клан. Сначала передайте руководство другому игроку.');
        }

        $clanId = $membership->clan_id;

        $membership->delete();

        $this->log($clanId, $user->id, ClanLogAction::LEFT, "Игрок {$user->name} покинул клан");
    }

    /**
     * @throws \RuntimeException
     */
    public function kickMember(User $kicker, User $target): void
    {
        $this->actions->run(clanId: $this->actions->clanId($kicker), userIds: collect([$kicker->id, $target->id]), action: function (Clan $clan, Collection $users) use ($kicker, $target): void {
            $kicker = $users->get($kicker->id);
            $target = $users->get($target->id);
            $this->requireMembership($kicker, (int) $clan->id);
            $this->kickMemberLocked($kicker, $target);
            $this->removeSkills($target, $clan);
        });
    }

    private function kickMemberLocked(User $kicker, User $target): void
    {
        $membership = $kicker->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if (! $membership->role->hasPermission(ClanPermission::KICK)) {
            throw new \RuntimeException('У вас нет прав исключать игроков из клана.');
        }

        if ($kicker->id === $target->id) {
            throw new \RuntimeException('Вы не можете исключить себя из клана.');
        }

        $targetMembership = ClanMember::where('clan_id', $membership->clan_id)
            ->where('user_id', $target->id)
            ->with('role')
            ->first();

        if ($targetMembership === null) {
            throw new \RuntimeException('Игрок не состоит в вашем клане.');
        }

        if ($targetMembership->role->is_leader) {
            throw new \RuntimeException('Нельзя исключить главу клана.');
        }

        $targetMembership->delete();

        $this->log(
            $membership->clan_id,
            $kicker->id,
            ClanLogAction::KICKED,
            "Игрок {$kicker->name} исключил {$target->name} из клана"
        );
    }

    public function addBonusPoints(ClanMember $member, int $amount): void
    {
        $member->increment('points', $amount);
        $member->refresh();

        $this->log(
            $member->clan_id,
            $member->user_id,
            ClanLogAction::BONUS_POINTS_EARNED,
            "Заработано бонусных очков: +{$amount} (итого: {$member->points})"
        );
    }

    private function requireMembership(User $user, int $clanId): void
    {
        if ($user->clanMembership === null || (int) $user->clanMembership->clan_id !== $clanId || $user->clanMembership->role === null) {
            throw new \RuntimeException(__('clan.action.membership_changed'));
        }
    }

    private function removeSkills(User $user, Clan $clan): void
    {
        if ($user->player_id !== null) {
            $player = Player::whereKey($user->player_id)->lockForUpdate()->first();
            if ($player !== null) {
                $this->skills->removeAllSkillsFromPlayer($player, $clan);
            }
        }
    }

    private function log(int $clanId, ?int $userId, ClanLogAction $action, string $details): void
    {
        $this->clanLogService->write($clanId, $userId, $action, $details);
    }
}
