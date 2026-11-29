<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['shop_item_classes', 'shop_item_sets'] as $dictionary) {
            Schema::create($dictionary, function (Blueprint $table): void {
                $table->id();
                $table->json('name');
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('shop_items', function (Blueprint $table): void {
            $table->foreignId('item_class_id')->nullable()->after('share_structure_category_id')
                ->constrained('shop_item_classes')->nullOnDelete();
            $table->foreignId('item_set_id')->nullable()->after('item_class_id')
                ->constrained('shop_item_sets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shop_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('item_set_id');
            $table->dropConstrainedForeignId('item_class_id');
        });
        Schema::dropIfExists('shop_item_sets');
        Schema::dropIfExists('shop_item_classes');
    }
};
