<?php

declare(strict_types=1);

namespace App\Modules\Battle\Presentation\Http;

use App\Modules\Battle\Application\DTOs\FightListFilterDTO;
use App\Modules\Battle\Application\DTOs\FightListItemDTO;
use App\Modules\Battle\Application\DTOs\FightListPageDTO;
use App\Modules\Battle\Application\UseCases\GetFightList;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class FightListController
{
    public function __construct(
        private readonly GetFightList $getFightList,
        private readonly GameSettingsService $gameSettings,
    ) {}

    /** HTML — первая загрузка Vue-страницы; JSON — смена вкладки, поиска и страницы без перезагрузки. */
    public function index(Request $request): View|JsonResponse
    {
        $mode = in_array($request->query('mode'), ['finished', 'all'], strict: true) ? $request->query('mode') : 'running';
        $filter = FightListFilterDTO::fromRequest($request);
        $page = max(1, (int) $request->query('page', 1));

        // «Текущие»/«Завершенные» бои показывают только эту локацию; «Все бои» — сервер целиком
        $locationId = $mode === 'all' ? null : $request->user()->location_id;

        $data = $this->toArray($this->getFightList->execute($mode, $filter, $page, $locationId));

        return $request->expectsJson()
            ? response()->json($data)->header('Cache-Control', 'no-store')
            : view('battle::fights', ['fightsPage' => $data + ['static' => $this->staticData($request->user())]]);
    }

    /** @return array<string, mixed> */
    private function toArray(FightListPageDTO $page): array
    {
        return [
            'mode' => $page->mode,
            'fights' => $page->fights->getCollection()->map(fn (FightListItemDTO $fight): array => [
                'id' => $fight->id,
                'title' => $fight->title,
                'typeLabel' => $fight->typeLabel,
                'startedAt' => $fight->startedAt,
                'rounds' => $fight->rounds,
                'duration' => $fight->duration,
                'winnerLabel' => $fight->winnerLabel,
                'locationId' => $fight->locationId,
                'locationName' => $fight->locationName,
                'logUrl' => route('fight.log', $fight->id),
                'players' => array_map(static fn (array $player): array => $player + [
                    'infoUrl' => route('info.user', $player['userId']),
                ], array_values($fight->players)),
                'monsters' => array_map(static fn (array $monster): array => $monster + [
                    'infoUrl' => route('info.monster', $monster['locationMonsterId']),
                ], array_values($fight->monsters)),
            ])->values()->all(),
            'pagination' => ['current' => $page->fights->currentPage(), 'last' => $page->fights->lastPage()],
            'filter' => [
                'title' => $page->filter->monsterName,
                'nick' => $page->filter->nick,
                'from' => $this->dateParts($page->filter->dateFrom),
                'to' => $this->dateParts($page->filter->dateTo),
            ],
        ];
    }

    /** @return array{day: int, month: int, year: int} */
    private function dateParts(?string $date): array
    {
        $value = $date !== null ? Carbon::parse($date) : Carbon::now();

        return ['day' => $value->day, 'month' => $value->month, 'year' => $value->year];
    }

    /** Данные, которые не меняются между запросами страницы. @return array<string, mixed> */
    private function staticData(User $user): array
    {
        $year = Carbon::now()->year;

        return [
            'urls' => ['fights' => route('fights'), 'location' => route('location')],
            'chatTime' => [
                'mode' => $this->gameSettings->get((int) $user->id)['chat_time_mode'],
                'timezone' => $this->gameSettings->get((int) $user->id)['chat_timezone'],
            ],
            'years' => [$year - 1, $year],
            'months' => array_map(static fn (string $month): string => __($month), [
                'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
                'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
            ]),
        ];
    }
}
