<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parser_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->boolean('ok')->nullable();
            $table->unsignedInteger('fetched')->nullable();
            $table->unsignedInteger('accepted')->nullable();
            $table->unsignedInteger('telegram_new')->nullable();
            $table->unsignedInteger('telegram_sent')->nullable();
            $table->unsignedInteger('telegram_failed')->nullable();
            $table->text('error')->nullable();
            $table->text('search_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parser_runs');
    }
};
