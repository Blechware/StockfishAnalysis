<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analysis_positions', function (Blueprint $table) {
            // MultiPV lines 2..n of the position, used for classification.
            $table->json('alternatives')->nullable()->after('pv');
        });

        Schema::table('analyses', function (Blueprint $table) {
            // De-duplication key for heuristic changes.
            $table->unsignedSmallInteger('analysis_version')->default(1)->after('engine_version');
        });
    }

    public function down(): void
    {
        Schema::table('analysis_positions', function (Blueprint $table) {
            $table->dropColumn('alternatives');
        });

        Schema::table('analyses', function (Blueprint $table) {
            $table->dropColumn('analysis_version');
        });
    }
};
