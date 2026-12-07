<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateTypes(true);

        Schema::create('holiday_gift_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('enabled')->default(false);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('opens_at');
            $table->timestamps();
        });

        Schema::create('holiday_gift_options', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->constrained('holiday_gift_campaigns')->cascadeOnDelete();
            $table->foreignId('share_item_id')->constrained()->cascadeOnDelete();
            $table->primary(['campaign_id', 'share_item_id']);
        });

        Schema::create('holiday_gift_points', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->constrained('holiday_gift_campaigns')->cascadeOnDelete();
            $table->foreignId('structure_id')->constrained()->cascadeOnDelete();
            $table->primary(['campaign_id', 'structure_id']);
        });

        Schema::create('holiday_gift_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('holiday_gift_campaigns')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('structure_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('item_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('gift_name');
            $table->dateTime('claimed_at');
            $table->dateTime('opened_at')->nullable();
            $table->unique(['campaign_id', 'user_id']);
        });

        if (DB::table('locations')->where('id', 5)->exists()) {
            DB::table('structures')->insert([
                'type' => 'holiday_gifts',
                'name' => json_encode(['ru' => 'Подарки под ёлкой', 'uk' => 'Подарунки під ялинкою'], JSON_THROW_ON_ERROR),
                'location_id' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep issued items and points readable if the feature is rolled back.
        DB::table('share_items')->where('type', 'holiday_gift')->update(['type' => 'chest']);
        DB::table('structures')->where('type', 'holiday_gifts')->update(['type' => 'shop']);
        Schema::dropIfExists('holiday_gift_claims');
        Schema::dropIfExists('holiday_gift_points');
        Schema::dropIfExists('holiday_gift_options');
        Schema::dropIfExists('holiday_gift_campaigns');
        $this->updateTypes(false);
    }

    private function updateTypes(bool $add): void
    {
        if (DB::getDriverName() !== 'mysql') {
            if ($add && DB::getDriverName() === 'sqlite') {
                Schema::table('share_items', fn (Blueprint $table) => $table->string('type')->default('resource')->change());
                Schema::table('structures', fn (Blueprint $table) => $table->string('type')->nullable()->default('shop')->change());
            }

            return;
        }

        foreach (['share_items' => 'holiday_gift', 'structures' => 'holiday_gifts'] as $table => $type) {
            $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'type'");
            if (! str_starts_with($column->Type, 'enum(')) {
                continue;
            }
            $types = str_getcsv(substr($column->Type, 5, -1), ',', "'", '');
            $types = array_values(array_filter($types, fn (string $value): bool => $value !== $type));
            if ($add) {
                $types[] = $type;
            }
            $enum = "'".implode("','", $types)."'";
            $default = $table === 'structures' ? 'shop' : 'resource';
            $nullable = $column->Null === 'YES' ? 'NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE `{$table}` MODIFY type ENUM({$enum}) {$nullable} DEFAULT '{$default}'");
        }
    }
};
