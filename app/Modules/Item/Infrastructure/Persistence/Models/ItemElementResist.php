<?php

declare(strict_types=1);

namespace App\Modules\Item\Infrastructure\Persistence\Models;

use App\Modules\Share\Domain\Enums\Element;
use Illuminate\Database\Eloquent\Model;

/** Сопротивление стихии на части доспеха: сумма всех стихий части не больше потолка. */
class ItemElementResist extends Model
{
    protected $fillable = ['item_id', 'element', 'value'];

    protected $casts = [
        'element' => Element::class,
        'value' => 'integer',
    ];
}
