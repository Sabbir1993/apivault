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
        Schema::create('full_check_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('url')->nullable();
            $table->string('status')->default('completed'); // pending, completed, failed
            $table->integer('performance_score')->nullable();
            $table->integer('seo_score')->nullable();
            $table->integer('orientation_score')->nullable();
            $table->integer('network_score')->nullable();
            $table->integer('overall_score')->nullable();
            $table->json('report_data')->nullable(); // Detailed metrics
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('full_check_results');
    }
};
