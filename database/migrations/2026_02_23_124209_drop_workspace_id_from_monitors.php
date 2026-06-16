<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropForeign(['workspace_id']);
            $table->dropIndex(['workspace_id', 'is_active']);
            $table->dropColumn('workspace_id');
            // Re-add index for just is_active since workspace_id is gone
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->foreignId('workspace_id')->nullable()->constrained()->cascadeOnDelete();
            $table->index(['workspace_id', 'is_active']);
        });
    }
};
