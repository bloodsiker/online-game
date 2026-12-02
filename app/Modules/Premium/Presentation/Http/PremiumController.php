<?php

declare(strict_types=1);

namespace App\Modules\Premium\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Premium\Application\Services\ExchangeDiamonds;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Premium\Infrastructure\Persistence\Models\PremiumLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class PremiumController extends Controller
{
    public function index(Request $request, PremiumBonusService $service): View|JsonResponse
    {
        abort_unless($service->ready(), 503, 'Премиум ещё не установлен. Примените миграцию premium_system.');
        $user = $request->user();
        $levels = PremiumLevel::query()->orderBy('level')->get();
        $period = $service->period($user->id);
        $currentLevel = $service->level($user->id);
        $rate = (int) DB::table('premium_settings')->where('id', 1)->value('gold_per_diamond');
        $configured = $rate > 0 && $levels->count() === 5 && $levels->every(fn ($level) => $level->required_diamond_cents !== null);
        $selected = max(1, min(5, $request->integer('level', $currentLevel?->level ?? 1)));
        $selectedLevel = $levels->firstWhere('level', $selected);
        $bonusTypes = PremiumBonus::cases();
        $requestId = (string) Str::uuid();

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('premium::index', compact('user', 'levels', 'period', 'currentLevel', 'rate', 'configured', 'selected', 'selectedLevel', 'bonusTypes', 'requestId'));
        }

        $points = $period?->diamond_cents ?? 0;
        $position = 0;
        foreach ($levels as $step) {
            if ($step->required_diamond_cents === null) {
                break;
            }
            if ($points >= $step->required_diamond_cents) {
                $position = $step->level * 20;

                continue;
            }
            $previous = $levels->firstWhere('level', $step->level - 1)?->required_diamond_cents ?? 0;
            $position = ($step->level - 1) * 20 + 20 * max(0, $points - $previous) / max(1, $step->required_diamond_cents - $previous);
            break;
        }

        $payload = [
            'kind' => 'premium',
            'labels' => __('premium'),
            'url' => route('premium.status'),
            'action' => route('premium.exchange'),
            'requestId' => $requestId,
            'amount' => (string) old('amount', '1'),
            'configured' => $configured,
            'selected' => $selected,
            'rate' => $rate,
            'rateLabel' => __('premium.rate', ['rate' => format_money($rate)]),
            'money' => $user->money,
            'diamond' => $user->diamond,
            'moneyLabel' => format_money($user->money),
            'diamondLabel' => format_money($user->diamond),
            'currentLevel' => $currentLevel?->level ?? 0,
            'currentLabel' => __('premium.current', ['level' => $currentLevel?->level ?? 0]),
            'expires' => $period?->expires_at->toIso8601String(),
            'expireLabel' => $period?->expires_at->format('d.m.Y H:i'),
            'serverNow' => now()->timestamp,
            'percent' => min(100, $position),
            'progressLabel' => __('premium.exchanged_total', ['amount' => format_money($points / 100)]),
            'levels' => $levels->map(fn ($level) => [
                'number' => $level->level,
                'name' => __('premium.level', ['level' => $level->level]),
                'url' => route('premium.status', ['level' => $level->level]),
                'threshold' => $level->required_diamond_cents === null ? '—' : format_money($level->required_diamond_cents / 100),
                'bonuses' => collect($bonusTypes)->filter(fn ($bonus) => $level->bonusEnabled($bonus))->map(fn ($bonus) => [
                    'key' => $bonus->value,
                    'title' => __('premium.bonus.'.$bonus->value),
                    'description' => __('premium.description.'.$bonus->value),
                    'value' => $bonus->display((float) ($level->bonuses[$bonus->value] ?? 0)),
                ])->values()->all(),
            ])->values()->all(),
            'message' => session('message'),
            'error' => session('errors')?->first(),
        ];

        return $request->expectsJson()
            ? response()->json($payload)->header('Cache-Control', 'private, no-store')
            : view('premium::vue-index', compact('payload'));
    }

    public function exchange(Request $request, ExchangeDiamonds $service): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'string', 'max:10'], 'request_id' => ['required', 'uuid']]);
        $receipt = $service->execute($request->user()->id, $data['amount'], $data['request_id']);

        $message = __('premium.exchanged', [
            'diamonds' => format_money($receipt->diamond_cents / 100), 'gold' => format_money($receipt->gold_amount),
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message])->header('Cache-Control', 'private, no-store')
            : redirect()->route('premium.status')->with('message', $message);
    }
}
