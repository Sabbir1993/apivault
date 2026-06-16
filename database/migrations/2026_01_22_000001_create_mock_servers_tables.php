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
        Schema::create('mock_servers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Owner
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mock_endpoints', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('mock_server_id')->constrained('mock_servers')->cascadeOnDelete();
            $table->string('method')->default('GET');
            $table->string('path'); // e.g. /users, /users/{id}
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Ensure unique path+method per server
            $table->unique(['mock_server_id', 'method', 'path']);
        });

        Schema::create('mock_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mock_endpoint_id')->constrained('mock_endpoints')->cascadeOnDelete();
            $table->string('name');
            $table->integer('status_code')->default(200);
            $table->json('headers')->nullable();
            $table->longText('body')->nullable();
            $table->boolean('is_default')->default(false);
            $table->json('conditions')->nullable(); // Array of rules: [{ 'target': 'query', 'key': 'id', 'operator': '=', 'value': '1' }]
            $table->integer('order')->default(0);
            $table->integer('delay')->default(0); // Delay in milliseconds
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mock_server_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mock_server_id')->constrained('mock_servers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission')->default('view'); // view, edit
            $table->timestamps();

            $table->unique(['mock_server_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mock_server_permissions');
        Schema::dropIfExists('mock_responses');
        Schema::dropIfExists('mock_endpoints');
        Schema::dropIfExists('mock_servers');
    }
};
