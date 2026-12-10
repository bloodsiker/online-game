<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemTooltip;

use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkillRequirement;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Что учит гримуар (предмет-книга): заклинание или пассивный навык и какие требования нужны, чтобы его изучить.
 * Данные берутся из magic_skill_books и magic_skill_requirements — те же, по которым проверяет изучение
 * LearnMagicSkillFromBook, поэтому описание на странице предмета и в тултипе не расходится с игрой.
 */
final class BookSpellInfo
{
    private const RELATIONS = 'magicSkillBook.magicSkill.requirements.skill';

    /** Заклинание, которое учит книга, либо null — предмет не книга или привязки нет. */
    public static function skillFor(ShareItem $item): ?MagicSkill
    {
        if ($item->type !== ShareItemType::BOOK) {
            return null;
        }

        $item->loadMissing(self::RELATIONS);

        return $item->magicSkillBook?->magicSkill;
    }

    /**
     * Требования для изучения. Строки с нулевым порогом («Колдовство ≥ 0») ничего не требуют и только шумят — скрываем.
     *
     * @return Collection<int, MagicSkillRequirement>
     */
    public static function requirements(MagicSkill $skill): Collection
    {
        return $skill->requirements->filter(fn (MagicSkillRequirement $req): bool => (int) $req->min_value > 0)->values();
    }

    /** Подзагружает заклинания для всех книг набора одним пакетом, чтобы тултипы списка не делали запрос на книгу. */
    public static function preload(iterable $shareItems): void
    {
        $books = collect($shareItems)->filter(fn ($item): bool => $item instanceof ShareItem && $item->type === ShareItemType::BOOK);
        if ($books->isNotEmpty()) {
            (new EloquentCollection($books->all()))->loadMissing(self::RELATIONS);
        }
    }

    public static function kindLabel(MagicSkill $skill): string
    {
        return $skill->is_passive ? __('Изучаемый навык') : __('Изучаемое заклинание');
    }
}
