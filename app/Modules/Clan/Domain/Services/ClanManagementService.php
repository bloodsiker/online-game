<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Services;

use App\Modules\Clan\Domain\Enums\ClanLogAction;
use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Clan\Domain\Models\ClanRole;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

/**
 * Управление кланом: звания (создание, права, удаление, раздача участникам) и тексты клана (описание, новости).
 * Выделено из ClanService — там остались создание клана, вступление, приглашения, выход и исключение.
 */
final class ClanManagementService
{
    public function __construct(
        private readonly ClanLogService $clanLogService,
        private readonly ClanActionTransaction $actions,
    ) {}

    /**
     * @throws \RuntimeException
     */
    public function saveMemberRoles(User $user, array $members): void
    {
        $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user, $members): void {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);
            $this->saveMemberRolesLocked($actor, $members);
        }, allMembers: true);
    }

    private function saveMemberRolesLocked(User $user, array $members): void
    {
        $membership = $user->clanMembership;
        if (! $membership->role->hasPermission(ClanPermission::CHANGE_RANKS)) {
            throw new \RuntimeException('У вас нет прав изменять звания участников.');
        }
        $clan = $membership->clan;
        $roles = ClanRole::where('clan_id', $clan->id)->get()->keyBy('id');
        $roster = ClanMember::where('clan_id', $clan->id)->get()->keyBy('user_id');
        $leaderRole = $roles->first(fn ($role) => $role->is_leader);
        $currentLeader = $leaderRole === null ? null : $roster->firstWhere('role_id', $leaderRole->id);
        if ($currentLeader === null) {
            throw new \RuntimeException(__('clan.action.missing_leader'));
        }
        $requested = collect($members)->map(fn ($data): int => (int) ($data['grade'] ?? 0));
        foreach ($requested as $userId => $roleId) {
            if (! $roster->has((int) $userId) || ! $roles->has($roleId)) {
                throw new \RuntimeException(__('clan.action.stale_roster'));
            }
        }
        $leaders = $requested->filter(fn ($roleId): bool => $roleId === (int) $leaderRole->id)->keys();
        if ($leaders->count() > 1) {
            throw new \RuntimeException(__('clan.action.multiple_leaders'));
        }
        $newLeaderId = (int) ($leaders->first() ?? $currentLeader->user_id);
        if ($newLeaderId !== (int) $currentLeader->user_id) {
            if ((int) $currentLeader->user_id !== (int) $user->id) {
                throw new \RuntimeException(__('clan.action.leader_only'));
            }
            $fallback = $roles->first(fn ($role) => ! $role->is_leader && $role->is_default);
            if ($fallback === null) {
                throw new \RuntimeException(__('clan.action.missing_fallback'));
            }
            $currentLeader->update(['role_id' => $fallback->id]);
            $roster->get($newLeaderId)->update(['role_id' => $leaderRole->id]);
            $clan->update(['owner_id' => $newLeaderId]);
            $this->log((int) $clan->id, $user->id, ClanLogAction::PROMOTED,
                "Игрок {$user->name} передал руководство кланом игроку с ID {$newLeaderId}");
        } elseif ($requested->has($currentLeader->user_id) && $requested->get($currentLeader->user_id) !== (int) $leaderRole->id) {
            throw new \RuntimeException(__('clan.action.select_leader'));
        }
        foreach ($requested as $userId => $roleId) {
            if ((int) $userId !== $newLeaderId && $roleId !== (int) $leaderRole->id) {
                $roster->get((int) $userId)->update(['role_id' => $roleId]);
            }
        }
    }

    /**
     * @throws \RuntimeException
     */
    public function addRole(User $user, string $name): ClanRole
    {
        return $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user, $name): ClanRole {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);

            return $this->addRoleLocked($actor, $name);
        }, allMembers: false);
    }

    private function addRoleLocked(User $user, string $name): ClanRole
    {
        $membership = $user->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if (! $membership->role->hasPermission(ClanPermission::CHANGE_PERMS)) {
            throw new \RuntimeException('У вас нет прав управлять ролями.');
        }

        return ClanRole::create([
            'clan_id' => $membership->clan_id,
            'name' => mb_substr($name, 0, 16),
            'permissions' => ClanPermission::CHAT->bit(),
            'is_leader' => false,
        ]);
    }

    /**
     * @throws \RuntimeException
     */
    public function saveRoles(User $user, array $grades): void
    {
        $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user, $grades): void {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);
            $this->saveRolesLocked($actor, $grades);
        }, allMembers: true);
    }

    private function saveRolesLocked(User $user, array $grades): void
    {
        $membership = $user->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if (! $membership->role->hasPermission(ClanPermission::CHANGE_PERMS)) {
            throw new \RuntimeException('У вас нет прав изменять полномочия.');
        }

        $clanId = $membership->clan_id;

        foreach ($grades as $roleId => $data) {
            /** @var ClanRole|null $role */
            $role = ClanRole::where('id', $roleId)->where('clan_id', $clanId)->first();

            if ($role === null || $role->is_leader) {
                continue;
            }

            $permissions = 0;

            foreach (($data['flags'] ?? []) as $slug => $checked) {
                $permission = ClanPermission::tryFrom($slug);

                if ($permission !== null && $checked) {
                    $permissions |= $permission->bit();
                }
            }

            $role->update([
                'name' => mb_substr($data['title'] ?? $role->name, 0, 16),
                'permissions' => $permissions,
            ]);
        }
    }

    /**
     * @throws \RuntimeException
     */
    public function deleteRole(User $user, ClanRole $role): void
    {
        $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user, $role): void {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);
            $this->deleteRoleLocked($actor, ClanRole::whereKey($role->id)->where('clan_id', $clan->id)->lockForUpdate()->firstOrFail());
        }, allMembers: false);
    }

    private function deleteRoleLocked(User $user, ClanRole $role): void
    {
        $membership = $user->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if ($role->clan_id !== $membership->clan_id) {
            throw new \RuntimeException('Роль не принадлежит вашему клану.');
        }

        if ($role->is_default || $role->is_leader) {
            throw new \RuntimeException('Нельзя удалить стандартную роль клана.');
        }

        if (! $membership->role->hasPermission(ClanPermission::CHANGE_PERMS)) {
            throw new \RuntimeException('У вас нет прав управлять ролями.');
        }

        $membersWithRole = ClanMember::where('clan_id', $membership->clan_id)
            ->where('role_id', $role->id)
            ->count();

        if ($membersWithRole > 0) {
            throw new \RuntimeException("Нельзя удалить звание: у {$membersWithRole} игр. установлено это звание. Сначала измените им звание.");
        }

        $role->delete();
    }

    /**
     * @throws \RuntimeException
     */
    public function saveDescription(User $user, string $description): void
    {
        $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user, $description): void {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);
            $this->saveDescriptionLocked($actor, $description);
        }, allMembers: false);
    }

    private function saveDescriptionLocked(User $user, string $description): void
    {
        $membership = $user->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if (! $membership->role->hasPermission(ClanPermission::CHANGE_NEWS)) {
            throw new \RuntimeException('У вас нет прав изменять описание клана.');
        }

        $membership->clan->update(['description' => $description]);

        $this->log($membership->clan_id, $user->id, ClanLogAction::CLAN_CREATED, "Игрок {$user->name} обновил описание клана");
    }

    public function saveNews(User $user, string $news1, string $news2, string $news3): void
    {
        $this->actions->run(clanId: $this->actions->clanId($user), userIds: collect([$user->id]), action: function (Clan $clan, Collection $users) use ($user, $news1, $news2, $news3): void {
            $actor = $users->get($user->id);
            $this->requireMembership($actor, (int) $clan->id);
            $this->saveNewsLocked($actor, $news1, $news2, $news3);
        }, allMembers: false);
    }

    private function saveNewsLocked(User $user, string $news1, string $news2, string $news3): void
    {
        $membership = $user->clanMembership;

        if ($membership === null) {
            throw new \RuntimeException('Вы не состоите в клане.');
        }

        if (! $membership->role->hasPermission(ClanPermission::CHANGE_NEWS)) {
            throw new \RuntimeException('У вас нет прав изменять новости клана.');
        }

        $membership->clan->update([
            'news_1' => $news1,
            'news_2' => $news2,
            'news_3' => $news3,
        ]);

        $this->log($membership->clan_id, $user->id, ClanLogAction::CLAN_CREATED, "Игрок {$user->name} обновил новости клана");
    }

    private function requireMembership(User $user, int $clanId): void
    {
        if ($user->clanMembership === null || (int) $user->clanMembership->clan_id !== $clanId || $user->clanMembership->role === null) {
            throw new \RuntimeException(__('clan.action.membership_changed'));
        }
    }

    private function log(int $clanId, ?int $userId, ClanLogAction $action, string $details): void
    {
        $this->clanLogService->write($clanId, $userId, $action, $details);
    }
}
