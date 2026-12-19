<?php

declare(strict_types=1);

namespace App\Modules\User\Presentation\Http;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\User\Application\Services\ProfileMarkupRenderer;
use App\Modules\User\Application\Services\UserProfileService;
use App\Modules\User\Infrastructure\Persistence\Models\UserProfile;
use App\Modules\User\Presentation\Http\Requests\UpdateProfileRequest;
use App\Modules\User\Presentation\Services\SettingsPagePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UserProfileController
{
    public function show(Request $request, SettingsPagePresenter $pages): View|JsonResponse
    {
        $profile = UserProfile::query()->where('user_id', $request->user()->id)->first();
        $data = ['tab' => 'profile', 'profile' => $profile];

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('interface::settings', $data);
        }

        $page = $pages->profile($profile);

        return $request->expectsJson()
            ? response()->json($page, headers: ['Cache-Control' => 'no-store'])
            : view('interface::settings-vue', compact('page'));
    }

    public function update(UpdateProfileRequest $request, UserProfileService $service, SettingsPagePresenter $pages): JsonResponse|RedirectResponse
    {
        $profile = $service->save(userId: $request->user()->id, data: $request->validated());
        $message = __('ui.profile_saved');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'success' => true,
                'message' => $message,
                'profile' => $pages->profile($profile)['profile'],
            ], headers: ['Cache-Control' => 'no-store']);
        }

        return redirect()
            ->route('settings.profile', $request->boolean('plain') ? ['plain' => 1] : [])
            ->with('message', $message);
    }

    /** Предпросмотр ББ-кодов анкеты — ровно так, как увидят другие игроки. */
    public function preview(Request $request, ProfileMarkupRenderer $renderer): JsonResponse
    {
        $text = mb_substr((string) $request->input('text', ''), 0, 5000);

        return response()->json(['html' => $renderer->render($text)], headers: ['Cache-Control' => 'no-store']);
    }

    /** Предметы рюкзака для кнопки «Предмет» в редакторе анкеты. */
    public function items(Request $request): JsonResponse
    {
        $items = Backpack::query()
            ->with('item.itemInfo')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('equipped')
            ->orderBy('sort_order')
            ->limit(300)
            ->get()
            ->filter(fn (Backpack $row): bool => $row->item?->itemInfo !== null)
            ->map(fn (Backpack $row): array => [
                'id' => (int) $row->item->id,
                'name' => $row->item->getName().($row->item->upgrade_lvl > 0 ? ' +'.$row->item->upgrade_lvl : ''),
                'color' => $row->item->itemInfo->rarity?->color() ?? '#666666',
                'image' => (string) $row->item->itemInfo->image,
                'count' => (int) $row->count,
                'equipped' => $row->isEquipped(),
            ])
            ->values();

        return response()->json(['items' => $items], headers: ['Cache-Control' => 'no-store']);
    }
}
