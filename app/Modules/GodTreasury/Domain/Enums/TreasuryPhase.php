<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Domain\Enums;

/** Этап похода в сокровищницу: поиск ключей на карте или сбор сундуков в зале. */
enum TreasuryPhase: string
{
    case Keys = 'keys';
    case Hall = 'hall';
}
