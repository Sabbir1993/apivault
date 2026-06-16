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
        Schema::create('install_logs', function (Blueprint $table) {
            $table->id();
            $table->string('domain')->nullable();
            $table->string('license_key')->nullable();
            $table->string('license_source')->nullable();
            $table->string('php_version')->nullable();
            $table->string('ip_address')->nullable();
            $table->json('extra_data')->nullable(); // For app_version, timestamps, etc.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('install_logs');
    }
};
