<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('openings', function (Blueprint $table) {
            $table->id();
            $table->string('eco', 8);
            $table->string('name');
            $table->text('pgn');
            $table->string('epd', 128);
            $table->timestamps();

            $table->index('epd');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('openings');
    }
};
