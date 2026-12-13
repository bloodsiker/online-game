<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Режим АФК в чате: с какого момента игрок отошёл и текст автоответа на приватные сообщения. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('afk_since')->nullable()->after('last_online_at');
            $table->string('afk_message', 200)->nullable()->after('afk_since');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['afk_since', 'afk_message']);
        });
    }
};
