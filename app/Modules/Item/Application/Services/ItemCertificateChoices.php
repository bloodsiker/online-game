<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Services;

use App\Modules\Item\Domain\Exceptions\ItemUseRejectedException;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Race\Infrastructure\Persistence\Models\Race;
use App\Modules\Race\Infrastructure\Persistence\Models\RaceAvatar;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Validator;

/** Проверка выбора игрока для сертификатов смены имени, расы и аватара. */
final class ItemCertificateChoices
{
    /** @throws ItemUseRejectedException */
    public function newName(User $user, string $name): string
    {
        $validator = Validator::make(
            ['name' => trim($name)],
            ['name' => ['required', 'string', 'min:3', 'max:50', 'unique:users,name,'.$user->id]],
            [
                'name.required' => __('Введите новое имя.'),
                'name.min' => __('Имя должно быть не менее :min символов.'),
                'name.max' => __('Имя должно быть не более :max символов.'),
                'name.unique' => __('Такое имя уже занято.'),
            ],
        );

        if ($validator->fails()) {
            throw new ItemUseRejectedException((string) $validator->errors()->first('name'));
        }

        return $validator->validated()['name'];
    }

    /** @throws ItemUseRejectedException */
    public function newRace(Player $player, int $raceId): Race
    {
        $race = Race::query()->find($raceId);

        if ($race === null) {
            throw new ItemUseRejectedException(__('Выберите расу.'));
        }

        if ((int) $race->id === (int) $player->race_id) {
            throw new ItemUseRejectedException(__('Это уже ваша текущая раса.'));
        }

        return $race;
    }

    /** @throws ItemUseRejectedException */
    public function newAvatar(User $user, Player $player, int $avatarId): RaceAvatar
    {
        $avatar = RaceAvatar::query()
            ->where('race_id', $player->race_id)
            ->where('sex', (string) $user->profile?->sex)
            ->find($avatarId);

        if ($avatar === null) {
            throw new ItemUseRejectedException(__('Выберите аватар вашей расы и пола.'));
        }

        if (public_media_path((string) $user->profile?->avatar) === $avatar->image_path) {
            throw new ItemUseRejectedException(__('Это уже ваш текущий аватар.'));
        }

        return $avatar;
    }
}
