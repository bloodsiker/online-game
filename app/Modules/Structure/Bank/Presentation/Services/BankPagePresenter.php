<?php

declare(strict_types=1);

namespace App\Modules\Structure\Bank\Presentation\Services;

use App\Modules\Structure\Bank\Application\DTOs\BankPageDTO;
use App\Modules\Structure\Bank\Application\DTOs\DepositsPageDTO;
use App\Modules\Structure\Bank\Domain\Models\BankDeposit;

final class BankPagePresenter
{
    public function bank(BankPageDTO $page): array
    {
        return $this->base('bank', 'Банк') + [
            'account' => $page->bankAccount,
            'money' => $page->money,
            'diamond' => $page->diamond,
            'bankBalance' => (string) $page->bankBalance,
            'logs' => array_map(fn (array $log): array => [
                ...$log,
                'amount' => (string) $log['amount'],
                'balanceAfter' => (string) $log['balanceAfter'],
            ], $page->logs),
            'pagination' => $this->pagination($page->pagination),
            'actionUrl' => route('bank', $this->routeParams() + ($page->pagination['currentPage'] > 1
                ? ['page' => $page->pagination['currentPage']]
                : [])),
            'lookupUrl' => route('bank.lookup'),
        ];
    }

    public function deposits(DepositsPageDTO $page): array
    {
        $terms = [];
        foreach ($page->terms as $days => $term) {
            $terms[] = $term + [
                'days' => (int) $days,
                'maturesAt' => now()->addDays((int) $days)->locale('ru')->translatedFormat('j F Y H:i'),
                'hasDeposit' => $page->hasDepositFor((int) $days),
            ];
        }

        return $this->base('deposits', 'Банк — Вклады') + [
            'money' => $page->money,
            'diamond' => $page->diamond,
            'terms' => $terms,
            'openDeposits' => $page->openDeposits
                ->map(fn (BankDeposit $deposit): array => [
                    'id' => (int) $deposit->id,
                    'label' => $page->terms[$deposit->term_days]['label'] ?? 'На '.$deposit->term_days.' дней',
                    'amount' => (int) $deposit->amount,
                    'percent' => $deposit->percent,
                    'accruedInterest' => $deposit->accruedInterest(),
                    'maturesAt' => $deposit->matures_at->locale('ru')->translatedFormat('j F Y H:i'),
                    'isMatured' => $deposit->isMatured(),
                ])
                ->values()
                ->all(),
            'actionUrl' => route('bank.deposits', $this->routeParams()),
        ];
    }

    public function stock(): array
    {
        return $this->base('stock', __('Акции'));
    }

    private function base(string $kind, string $title): array
    {
        $params = $this->routeParams();

        return [
            'kind' => $kind,
            'title' => $title,
            'tabs' => [
                ['key' => 'bank', 'label' => 'Банк', 'url' => route('bank', $params)],
                ['key' => 'deposits', 'label' => 'Депозит', 'url' => route('bank.deposits', $params)],
                ['key' => 'stock', 'label' => 'Акции', 'url' => route('premium.stock', $params + ['from' => 'bank'])],
            ],
            'exit' => ['label' => 'Выход', 'url' => route('location')],
        ];
    }

    /** @return array<string, string> */
    private function routeParams(): array
    {
        $id = request()->query('id');

        return is_string($id) && $id !== '' ? ['id' => $id] : [];
    }

    /**
     * @param  array{hasPages: bool, currentPage: int, lastPage: int, pageFrom: int, pageTo: int, urls: array<int, string>}  $pagination
     * @return array{current: int, last: int, firstUrl: ?string, lastUrl: ?string, previous: ?string, next: ?string, pages: array<int, string>}
     */
    private function pagination(array $pagination): array
    {
        $current = (int) $pagination['currentPage'];
        $last = max(1, (int) $pagination['lastPage']);
        $urls = $pagination['urls'];
        $from = max(1, $current - 5);
        $to = min($last, $current + 5);
        $pages = [];

        for ($page = $from; $page <= $to; $page++) {
            $pages[$page] = $urls[$page];
        }

        return [
            'current' => $current,
            'last' => $last,
            'firstUrl' => $urls[1] ?? null,
            'lastUrl' => $urls[$last] ?? null,
            'previous' => $current > 1 ? ($urls[$current - 1] ?? null) : null,
            'next' => $current < $last ? ($urls[$current + 1] ?? null) : null,
            'pages' => $pages,
        ];
    }
}
