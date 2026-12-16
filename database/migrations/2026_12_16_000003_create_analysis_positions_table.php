<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_positions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('analysis_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('ply');
            $table->string('fen', 128);
            $table->string('move_san', 16)->nullable();
            $table->string('move_uci', 8)->nullable();
            $table->integer('eval_cp')->nullable();
            $table->integer('eval_mate')->nullable();
            $table->string('best_move_uci', 8)->nullable();
            $table->string('best_move_san', 16)->nullable();
            $table->json('pv')->nullable();
            $table->unsignedTinyInteger('depth_reached')->nullable();
            $table->float('win_chance')->nullable();
            $table->string('classification', 16)->nullable();
            $table->timestamps();

            $table->unique(['analysis_id', 'ply']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_positions');
    }
};
