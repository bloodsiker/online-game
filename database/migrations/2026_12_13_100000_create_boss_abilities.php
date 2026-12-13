<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Справочник способностей боссов: имя, описание, иконка и пресет конфига.
 * Поведение по-прежнему задаёт mechanic_type (класс в коде), у босса остаются
 * триггеры, приоритет и только отличающиеся от пресета ключи config.
 */
return new class extends Migration
{
    /** slug => [mechanic_type, ru, uk, default_config] */
    private const ABILITIES = [
        'enrage' => ['enrage', 'Ярость', 'Лють', null],
        'regeneration' => ['regeneration', 'Регенерация', 'Регенерація', null],
        'summon_minions' => ['summon_minions', 'Вызов миньонов', 'Виклик посіпак', null],
        'aoe_attack' => ['aoe_attack', 'Массовая атака', 'Масова атака', null],
        'shield' => ['shield', 'Щит', 'Щит', null],
        'death_explosion' => ['death_explosion', 'Взрыв при смерти', 'Вибух після смерті', null],
        'teleport' => ['teleport', 'Телепортация', 'Телепортація', null],
        'buff_self' => ['buff_self', 'Усиление', 'Посилення', null],
        'debuff_player' => ['debuff_player', 'Ослабление игрока', 'Послаблення гравця', null],
        'life_drain' => ['life_drain', 'Вампиризм', 'Вампіризм', null],
        'reflect_damage' => ['reflect_damage', 'Отражение урона', 'Віддзеркалення шкоди', null],
        'immunity' => ['immunity', 'Иммунитет', 'Імунітет', null],
        'berserk' => ['berserk', 'Берсерк', 'Берсерк', null],
        'mirror_image' => ['mirror_image', 'Зеркальное отражение', 'Дзеркальне відображення', null],
        'damage_to_heal' => ['damage_to_heal', 'Конвертация урона в лечение', 'Перетворення шкоди на лікування', null],
        'mass_debuff' => ['mass_debuff', 'Массовый дебафф', 'Масовий дебаф', null],
        'dispel_players' => ['dispel_players', 'Стирание эффектов', 'Стирання ефектів', null],
        'revive' => ['revive', 'Воскрешение', 'Воскресіння', null],
        // Пресеты массовых дебаффов: один класс, разные способности.
        'mass_silence' => ['mass_debuff', 'Массовое безмолвие', 'Масова безмовність', ['effect_type' => 'silence']],
        'mass_blind' => ['mass_debuff', 'Массовое ослепление', 'Масове осліплення', ['effect_type' => 'blind']],
        'mass_stun' => ['mass_debuff', 'Массовое оглушение', 'Масове оглушення', ['effect_type' => 'stun']],
        'mass_paralysis' => ['mass_debuff', 'Массовый паралич', 'Масовий параліч', ['effect_type' => 'paralysis']],
        'mass_poison' => ['mass_debuff', 'Массовое отравление', 'Масове отруєння', ['effect_type' => 'poison']],
        'mass_bleed' => ['mass_debuff', 'Массовое кровотечение', 'Масова кровотеча', ['effect_type' => 'bleed']],
        'mass_burn' => ['mass_debuff', 'Массовый поджог', 'Масовий підпал', ['effect_type' => 'burn']],
        'mass_curse' => ['mass_debuff', 'Массовое проклятие', 'Масове прокляття', null],
    ];

    public function up(): void
    {
        Schema::create('boss_abilities', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('mechanic_type', 32);
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon')->nullable();
            $table->json('default_config')->nullable();
            $table->timestamps();
        });

        Schema::table('boss_mechanics', function (Blueprint $table): void {
            $table->foreignId('boss_ability_id')->nullable()->after('monster_id')
                ->constrained('boss_abilities')->restrictOnDelete();
        });

        $now = now();
        foreach (self::ABILITIES as $slug => [$type, $ru, $uk, $config]) {
            DB::table('boss_abilities')->insert([
                'slug' => $slug,
                'mechanic_type' => $type,
                'name' => json_encode(['ru' => $ru, 'uk' => $uk], JSON_UNESCAPED_UNICODE),
                'default_config' => $config === null ? null : json_encode($config),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $ids = DB::table('boss_abilities')->pluck('id', 'slug');
        foreach (DB::table('boss_mechanics')->get(['id', 'mechanic_type', 'config']) as $mechanic) {
            $slug = (string) $mechanic->mechanic_type;
            if ($slug === 'mass_debuff') {
                $config = json_decode((string) $mechanic->config, true) ?: [];
                $slug = isset($config['effect_id']) ? 'mass_curse'
                    : (isset($config['effect_type'], $ids['mass_'.$config['effect_type']]) ? 'mass_'.$config['effect_type'] : 'mass_debuff');
            }
            if (isset($ids[$slug])) {
                DB::table('boss_mechanics')->where('id', $mechanic->id)->update(['boss_ability_id' => $ids[$slug]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('boss_mechanics', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('boss_ability_id');
        });
        Schema::dropIfExists('boss_abilities');
    }
};
