<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Clan\Application\UseCases\ContributeClanWarehouseBuild;
use App\Modules\Clan\Application\UseCases\GetClanWarehouseBuildPage;
use App\Modules\Clan\Application\UseCases\UpgradeClanWarehouse;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Presentation\Services\WarehousePagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/** Раздел «Постройка» кланового хранилища: сдача ресурсов на следующий уровень. */
class ClanWarehouseBuildController extends Controller
{
    private const TOOLTIP_PREFIX = 'wb';

    private const LABELS = [
        'Постройка хранилища пока недоступна.', 'Уровень хранилища:', 'построено полностью', 'Уровень', 'вместимость',
        'построен', 'Прогресс постройки', 'Ресурс', 'Собрано', 'У вас', 'Сдать', 'собрано', 'Сдать на постройку',
        'Вклад игроков', 'Игрок', 'Вклад', 'Пока никто ничего не сдал', 'Поднять уровень',
        'Все ресурсы собраны. Поднимите уровень хранилища.', 'Сдача на постройку', 'Сколько сдать на постройку хранилища?',
        'Осталось собрать:', 'Количество:', 'из', 'Все', 'Отмена', 'Закрыть', 'Нет в рюкзаке', 'Ресурсы для постройки',
    ];

    public function __construct(
        private readonly WarehousePagePresenter $presenter,
        private readonly GetClanWarehouseBuildPage $getPage,
        private readonly ContributeClanWarehouseBuild $contribute,
        private readonly UpgradeClanWarehouse $upgrade,
        private readonly ItemTooltipCollector $collector,
    ) {}

    public function __invoke(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $structure = Structure::findOrFail($id);
        abort_unless($structure->isClanWarehouse(), 404);
        abort_unless((int) $structure->location_id === (int) $user->location_id, 403);

        $membership = $user->clanMembership;
        if ($membership === null) {
            return $this->fail($request, 'Вы не состоите в клане.', route('clan'));
        }
        if (! $membership->clan->hasPaidTax()) {
            return $this->fail($request, 'Клановое хранилище заблокировано до оплаты ежемесячного налога.', route('location'));
        }

        $failed = false;
        if ($request->isMethod('POST')) {
            $upgrade = $request->input('action') === 'upgrade';
            $data = $upgrade ? [] : $request->validate([
                'amount' => ['required', 'array'],
                'amount.*' => ['nullable', 'integer', 'min:0'],
            ]);
            try {
                session()->flash('message', $upgrade
                    ? $this->upgrade->execute($user)
                    : $this->contribute->execute($user, $data['amount']));
            } catch (RuntimeException $e) {
                $failed = true;
                session()->flash('message', __($e->getMessage()));
            }
            $user->refresh();
            $membership = $user->clanMembership()->first();
        }

        $clan = $membership->clan()->first();
        $url = route('clan.warehouse.build', ['id' => $id]);
        $level = $request->query('level');
        $build = $this->getPage->execute($user, $clan, is_numeric($level) ? (int) $level : null, $url);
        if ($build !== null) {
            // Тултипы ресурсов: шаблоны предметов (share_items) с префиксом, чтобы id не пересекались с экземплярами.
            $shareIds = array_values(array_filter(array_map(static fn (array $row): int => $row['money'] ? 0 : (int) $row['key'], $build['requirements'])));
            if ($shareIds !== []) {
                $this->collector->collectFrom(new ShareItemTooltipStrategy(ShareItem::query()->whereIn('id', $shareIds)->get(), self::TOOLTIP_PREFIX));
            }
            foreach ($build['requirements'] as &$row) {
                $row['tooltipId'] = $row['money'] ? null : self::TOOLTIP_PREFIX.$row['key'];
            }
            unset($row);
            $build['labels'] = [];
            foreach (self::LABELS as $key) {
                $build['labels'][$key] = __($key);
            }
        }
        $used = ClanWarehouse::where('clan_id', $clan->id)->where('structure_id', $id)->count();
        $page = $this->presenter->clan($structure, $clan, 'build', [], $used, $this->collector->all()) + ['build' => $build];

        if (! $request->expectsJson()) {
            return view('warehouse::vue-page', compact('page'));
        }
        if ($request->isMethod('POST')) {
            return response()->json([
                'page' => $page,
                'message' => session()->pull('message', ''),
                'success' => ! $failed,
                'wallet' => ['money' => (int) $user->money, 'diamond' => (int) $user->diamond],
            ]);
        }

        return response()->json($page);
    }

    private function fail(Request $request, string $message, string $redirect): mixed
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => __($message)], 403);
        }
        session()->flash('message', $message);

        return redirect($redirect);
    }
}
