<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** user_id = NULL означает автоматический переход («Система»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_status_histories', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // история не удаляется: откат возможен, только если нет системных записей
        Schema::table('event_status_histories', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
