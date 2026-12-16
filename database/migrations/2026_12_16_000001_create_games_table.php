<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('source', 16);
            $table->string('source_id')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->longText('pgn');
            $table->string('white')->nullable();
            $table->string('black')->nullable();
            $table->string('result', 8)->nullable();
            $table->json('headers')->nullable();
            $table->timestamp('played_at')->nullable();
            $table->string('opening_eco', 8)->nullable();
            $table->string('opening_name')->nullable();
            $table->unsignedSmallInteger('opening_ply')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
