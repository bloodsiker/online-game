<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanTaxPayment;
use App\Modules\Clan\Domain\Models\ClanTreasuryLog;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Clan\Domain\Models\ClanWarehouseContribution;
use App\Modules\Clan\Domain\Models\ClanWarehouseLevel;
use App\Modules\Clan\Domain\Models\ClanWarehouseLog;
use App\Modules\Clan\Domain\Services\ClanWarehouseBuildProgress;
use Illuminate\Http\Request;

class ClanController extends Controller
{
    public function list()
    {
        $clans = Clan::withCount('members')
            ->orderByDesc('id')
            ->get();

        return view('admin.clan.list', compact('clans'));
    }

    public function info(Request $request, Clan $clan)
    {
        $clan->load([
            'members.user',
            'members.role',
            'learnedSkills.definition',
            'roles',
        ]);

        $warehouse = ClanWarehouse::where('clan_id', $clan->id)
            ->with('item.itemInfo', 'depositor')
            ->get();

        $treasuryLogs = ClanTreasuryLog::where('clan_id', $clan->id)
            ->with('user')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $warehouseLogs = ClanWarehouseLog::where('clan_id', $clan->id)
            ->with('user', 'item.itemInfo')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $taxPayments = ClanTaxPayment::query()
            ->where('clan_id', $clan->id)
            ->with(['user', 'structure'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $buildLevels = $this->warehouseBuildLevels($clan);

        return view('admin.clan.info', compact('clan', 'warehouse', 'treasuryLogs', 'warehouseLogs', 'taxPayments', 'buildLevels'));
    }

    /**
     * Прогресс постройки хранилища по уровням: построенные и текущий строящийся.
     *
     * @return list<array{level: int, capacity: int, built: bool, percent: float, resources: list<array{key: int, name: string, image: ?string, required: int, contributed: int}>, players: list<array{name: string, percent: float, amounts: array<int, int>}>}>
     */
    private function warehouseBuildLevels(Clan $clan): array
    {
        $current = max(1, (int) $clan->warehouse_level);
        $levels = ClanWarehouseLevel::with('items.shareItem')
            ->where('level', '<=', $current + 1)
            ->orderByDesc('level')
            ->get();
        $contributions = ClanWarehouseContribution::with('user:id,name')
            ->where('clan_id', $clan->id)
            ->get()
            ->groupBy('level');

        $result = [];
        foreach ($levels as $level) {
            $rows = $contributions->get($level->level, collect());
            $progress = ClanWarehouseBuildProgress::forLevel($level, $rows);

            $resources = [];
            if ($level->money > 0) {
                $resources[] = ['key' => ClanWarehouseContribution::MONEY, 'name' => 'Монеты', 'image' => null, 'required' => (int) $level->money, 'contributed' => $progress->contributed(ClanWarehouseContribution::MONEY)];
            }
            foreach ($level->items as $item) {
                if ($item->count > 0) {
                    $resources[] = [
                        'key' => (int) $item->share_item_id,
                        'name' => $item->shareItem?->name ?? '#'.$item->share_item_id,
                        'image' => $item->shareItem?->image,
                        'required' => (int) $item->count,
                        'contributed' => $progress->contributed((int) $item->share_item_id),
                    ];
                }
            }

            $names = $rows->mapWithKeys(fn (ClanWarehouseContribution $row): array => [$row->user_id => $row->user?->name ?? '#'.$row->user_id]);
            $players = [];
            foreach ($progress->userIds() as $userId) {
                $players[] = [
                    'name' => $names[$userId] ?? '#'.$userId,
                    'percent' => $progress->userPercent($userId),
                    'amounts' => collect($resources)->mapWithKeys(fn (array $resource): array => [$resource['key'] => $progress->userAmount($userId, $resource['key'])])->all(),
                ];
            }

            $result[] = [
                'level' => (int) $level->level,
                'capacity' => (int) $level->capacity,
                'built' => $level->level <= $current,
                'percent' => $progress->percent(),
                'resources' => $resources,
                'players' => $players,
            ];
        }

        return $result;
    }
}
