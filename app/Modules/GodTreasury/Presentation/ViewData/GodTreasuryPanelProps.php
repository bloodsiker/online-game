<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Presentation\ViewData;

use App\Modules\GodTreasury\Application\DTOs\GodTreasuryPanelDTO;

/** Начальные данные Vue-панели Сокровищницы богов: состояние, адреса и переведённые подписи. */
final class GodTreasuryPanelProps
{
    /** @return array<string, mixed> */
    public static function make(GodTreasuryPanelDTO $panel): array
    {
        return [
            'panel' => $panel->toArray(),
            'csrf' => csrf_token(),
            'urls' => [
                'state' => route('god-treasury.state'),
                'mechanism' => $panel->mechanismUrl,
                'hall' => $panel->hallUrl,
                'exit' => $panel->exitUrl,
                'location' => $panel->locationUrl,
                'loot' => $panel->lootUrl,
                'sealOpen' => asset('img/god-treasury/seal-open.webp'),
                'sealClosed' => asset('img/god-treasury/seal-closed.webp'),
                // Большая печать на фоне локации: на неё нажимают, чтобы вставить ключ.
                'sealOpenLarge' => asset('img/god-treasury/seal-open-500.webp'),
                'sealClosedLarge' => asset('img/god-treasury/seal-closed-500.webp'),
            ],
            'labels' => [
                'title' => __('Сокровищница богов'),
                'keysTimer' => __('Поиск ключей:'),
                'hallTimer' => __('Время в зале:'),
                'heldKey' => __('Ключ в руках:'),
                'none' => __('нет'),
                'noKey' => __('Ключ не найден'),
                'seals' => __('Печати'),
                'chests' => __('Сундуки'),
                'sealOpened' => __('Печать открыта'),
                'sealClosed' => __('Печать закрыта'),
                'openMechanism' => __('Открыть механизм'),
                'sealHint' => __('Нажмите на печать, чтобы вставить ключ.'),
                'opened' => __('открыта ✓'),
                'closed' => __('закрыта'),
                'enterHall' => __('Войти в зал'),
                'doorLocked' => __('Дверь заперта'),
                'chestsHidden' => __('Сундуки спрятаны по залу — бегайте и ищите.'),
                'chestsFound' => __('Найдено сундуков:'),
                'allChests' => __('Все сундуки открыты.'),
                'chestsHere' => __('Здесь сундуков: :count — открыть'),
                'noChestsHere' => __('На этой клетке сундуков нет.'),
                'exit' => __('Покинуть сокровищницу'),
                'exitTitle' => __('Выход из сокровищницы'),
                'exitKeys' => __('Покинуть сокровищницу? Руна уже потрачена, ключи пропадут.'),
                'exitHall' => __('Покинуть сокровищницу? Невскрытые сундуки пропадут, полученная добыча останется.'),
                'failed' => __('Не удалось выполнить действие.'),
            ],
        ];
    }
}
