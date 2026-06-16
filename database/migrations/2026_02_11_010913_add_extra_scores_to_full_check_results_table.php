<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('full_check_results', function (Blueprint $table) {
            $table->integer('accessibility_score')->nullable()->after('network_score');
            $table->integer('best_practices_score')->nullable()->after('accessibility_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('full_check_results', function (Blueprint $table) {
            $table->dropColumn(['accessibility_score', 'best_practices_score']);
        });
    }
};
