<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_documentations', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique(); // Public identifier
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Creator
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('request_ids')->nullable(); // Array of Request IDs to include
            $table->json('settings')->nullable(); // Formatting options (e.g., specific theme, layout)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_documentations');
    }
};
