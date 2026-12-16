<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('depth');
            $table->string('engine_name', 64);
            $table->string('engine_version', 64);
            $table->json('settings')->nullable();
            $table->string('status', 16)->default('queued');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->text('error')->nullable();
            $table->float('white_accuracy')->nullable();
            $table->float('black_accuracy')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['game_id', 'depth', 'engine_version']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
