<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('url');
            $table->string('method')->default('GET');
            $table->json('headers')->nullable();
            $table->text('body')->nullable();
            $table->integer('expected_status')->default(200);
            $table->integer('interval_minutes')->default(5); // 1, 5, 15, 60
            $table->boolean('is_active')->default(true);
            $table->string('alert_email')->nullable();
            $table->string('alert_webhook')->nullable();
            $table->string('alert_slack')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'is_active']);
            $table->index('last_checked_at');
        });

        Schema::create('monitor_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->integer('status_code')->nullable();
            $table->float('response_time_ms')->default(0);
            $table->boolean('is_success')->default(false);
            $table->text('error_message')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->index(['monitor_id', 'checked_at']);
            $table->index('is_success');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_checks');
        Schema::dropIfExists('monitors');
    }
};
