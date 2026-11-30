<?php

declare(strict_types=1);

namespace App\Modules\Skill\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    use HasFactory;
    use HasLegacyTranslations;

    public $translatable = ['name', 'description'];

    public const SKILL_HAND_ID = 1;

    /** «Владение луком» — оружие с этим навыком стреляет стрелами из колчана. */
    public const SKILL_BOW_ID = 17;

    /** «Колдовство» — навык, усиливающий силу заклинаний и снижающий их стоимость маны, см. HitCalculator::weaponSkillMultiplier(). */
    public const SKILL_MAGIC_ID = 27;

    /** Навыки магического оружия: качаются заклинаниями, пока предмет в руках (см. PlayerSkillService::gainSpellExperience()). */
    public const SKILL_STAFF_ID = 10;

    public const SKILL_TOME_ID = 11;

    public const SKILL_SPHERE_ID = 12;

    public const MAGIC_WEAPON_SKILL_IDS = [self::SKILL_STAFF_ID, self::SKILL_TOME_ID, self::SKILL_SPHERE_ID];

    protected $fillable = ['name', 'description', 'type'];
}
