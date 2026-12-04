<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Репутация «Джагернауты»: +5 за босса с изученным пособием (до порога, у каждого босса свой),
 * обмен частей боссов на «Искру» у охотника-приёмщика (количество растёт с рангом репутации).
 */
return new class extends Migration
{
    /** Уровень босса → [база обмена за часть, порог репутации, после которого босс репутацию не даёт]. */
    private const BOSS_PARTS = [
        2371 => ['base' => 10, 'cap' => 500],
        2373 => ['base' => 20, 'cap' => 1000],
        2375 => ['base' => 40, 'cap' => 2000],
        2377 => ['base' => 60, 'cap' => 3000],
        2379 => ['base' => 80, 'cap' => null],
    ];

    public function up(): void
    {
        Schema::create('reputation_trophy_exchanges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('structure_id')->constrained('structures')->cascadeOnDelete();
            $table->foreignId('reputation_id')->constrained('reputations')->cascadeOnDelete();
            $table->foreignId('share_item_id')->constrained('share_items')->cascadeOnDelete();
            $table->foreignId('reward_share_item_id')->constrained('share_items')->cascadeOnDelete();
            $table->unsignedInteger('base_amount');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['structure_id', 'share_item_id']);
        });

        Schema::table('boss_knowledge_manuals', function (Blueprint $table): void {
            $table->foreignId('reputation_id')->nullable()->after('required_knowledge')->constrained('reputations')->nullOnDelete();
            $table->unsignedSmallInteger('reputation_points')->default(5)->after('reputation_id');
            $table->unsignedInteger('reputation_cap')->nullable()->after('reputation_points')
                ->comment('Начиная с этого количества очков репутации босс перестаёт её давать; NULL — без предела');
        });

        $now = now();
        $json = static fn (string $ru, string $uk): string => json_encode(['ru' => $ru, 'uk' => $uk], JSON_UNESCAPED_UNICODE);

        $rewardId = DB::table('share_items')->insertGetId([
            'type' => 'resource',
            'rarity' => 'rare',
            'is_stackable' => 1,
            'is_sell' => 0,
            'is_auction_sellable' => 0,
            'price' => 0,
            'name' => $json('Искра', 'Іскра'),
            'description' => $json(
                'Когда исполин падает, из его угасающего сердца вырывается живая искра — последний отблеск древней силы. Она не гаснет и не знает покоя: парит над ладонью, дрожит и тянется к рунам, будто помнит пламя богов. Говорят, лишь такой огонь способен пробудить спящие руны.',
                'Коли велетень падає, з його згасаючого серця вихоплюється жива іскра — останній відблиск давньої сили. Вона не гасне й не знає спокою: ширяє над долонею, тремтить і тягнеться до рун, ніби пам\'ятає полум\'я богів. Кажуть, лише такий вогонь здатен пробудити сплячі руни.',
            ),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $npcId = DB::table('npcs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'location_id' => 4,
            'is_active' => 1,
            'description_legacy' => 'Охотник, принимающий трофеи с боссов.',
            'name' => $json('Вальдор Клыколом', 'Вальдор Іклолом'),
            'description' => $json(
                'Седой охотник, что не боится ни одного исполина. Принимает части боссов и платит за них Искрами.',
                'Сивий мисливець, який не боїться жодного велетня. Приймає частини босів і платить за них Іскрами.',
            ),
            'hide_location' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $reputationId = DB::table('reputations')->insertGetId([
            'npc_id' => $npcId,
            'quest_cooldown_hours' => 48,
            'name' => $json('Джагернауты', 'Джагернаути'),
            'description' => $json(
                'Те, кто не отступает перед исполинами. Каждый побеждённый босс, чьё пособие вы изучили, приносит +5 репутации, а чем выше ранг, тем щедрее обмен трофеев.',
                'Ті, хто не відступає перед велетнями. Кожен переможений бос, чий посібник ви вивчили, приносить +5 репутації, а чим вищий ранг, тим щедріший обмін трофеїв.',
            ),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tiers = [
            [0, 500, null],
            [500, 1000, ['Знак охотника', 'Знак мисливця']],
            [1000, 2000, ['Печать укротителя', 'Печатка приборкувача']],
            [2000, 3000, ['Клеймо исполина', 'Тавро велетня']],
            [3000, null, ['Медаль поклонения', 'Медаль поклоніння']],
        ];
        foreach ($tiers as [$min, $max, $medal]) {
            DB::table('reputation_tiers')->insert([
                'reputation_id' => $reputationId,
                'min_points' => $min,
                'max_points' => $max,
                'medal_name' => $medal === null ? null : $json($medal[0], $medal[1]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $structureId = DB::table('structures')->insertGetId([
            'type' => 'reputation_exchange',
            'exchange_type' => 'trophy',
            'npc_id' => $npcId,
            'location_id' => 4,
            'reputation_id' => $reputationId,
            'name' => $json('Приём трофеев', 'Прийом трофеїв'),
            'description' => $json(
                'Сдайте части боссов и получите Искры.',
                'Здайте частини босів і отримайте Іскри.',
            ),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $sort = 0;
        foreach (self::BOSS_PARTS as $partId => $config) {
            DB::table('reputation_trophy_exchanges')->insert([
                'structure_id' => $structureId,
                'reputation_id' => $reputationId,
                'share_item_id' => $partId,
                'reward_share_item_id' => $rewardId,
                'base_amount' => $config['base'],
                'sort_order' => $sort++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('boss_knowledge_manuals')->where('boss_part_share_item_id', $partId)->update([
                'reputation_id' => $reputationId,
                'reputation_points' => 5,
                'reputation_cap' => $config['cap'],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('boss_knowledge_manuals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reputation_id');
            $table->dropColumn(['reputation_points', 'reputation_cap']);
        });
        Schema::dropIfExists('reputation_trophy_exchanges');

        $reputationId = DB::table('reputations')->where('name->ru', 'Джагернауты')->value('id');
        if ($reputationId !== null) {
            DB::table('structures')->where('reputation_id', $reputationId)->delete();
            DB::table('reputation_tiers')->where('reputation_id', $reputationId)->delete();
            $npcId = DB::table('reputations')->where('id', $reputationId)->value('npc_id');
            DB::table('reputations')->where('id', $reputationId)->delete();
            DB::table('npcs')->where('id', $npcId)->delete();
        }
        DB::table('share_items')->where('name->ru', 'Искра')->delete();
    }
};
