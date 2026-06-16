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
        Schema::create('monitor_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monitor_check_id')->nullable()->constrained()->nullOnDelete();
            $table->string('alert_type'); // 'email', 'webhook', 'slack'
            $table->json('payload')->nullable();
            $table->string('status')->default('pending'); // 'pending', 'sent', 'failed'
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitor_alerts');
    }
};
