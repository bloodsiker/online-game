<?php

declare(strict_types=1);

namespace App\Modules\User\Presentation\Http;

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
}
