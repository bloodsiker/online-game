<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\GodTreasury\Application\Services\GodTreasuryPanel;
use App\Modules\GodTreasury\Application\UseCases\EnterHall;
use App\Modules\GodTreasury\Application\UseCases\OpenMechanism;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

final class GodTreasuryController extends Controller
{
    /** Свежее состояние панели — Vue перерисовывает её после действий без перезагрузки локации. */
    public function state(GodTreasuryPanel $panels): JsonResponse
    {
        return response()->json(['panel' => $panels->forUser($this->user())?->toArray()], headers: ['Cache-Control' => 'no-store']);
    }

    public function mechanism(OpenMechanism $openMechanism): JsonResponse|RedirectResponse
    {
        return $this->answer($openMechanism->execute($this->user()));
    }

    public function hall(EnterHall $enterHall): JsonResponse|RedirectResponse
    {
        return $this->answer($enterHall->execute($this->user()));
    }

    private function answer(string $message): JsonResponse|RedirectResponse
    {
        if (request()->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('location');
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
