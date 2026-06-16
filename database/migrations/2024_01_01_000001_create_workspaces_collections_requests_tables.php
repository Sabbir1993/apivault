<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('visibility')->default('team'); // team, private
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('collections')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Last editor
            $table->string('name');
            $table->string('method')->default('GET');
            $table->text('url')->nullable();
            $table->text('description')->nullable();
            
            // Storing complex data as JSON
            $table->json('headers')->nullable(); // Key-value pairs
            $table->json('params')->nullable(); // Query params
            $table->json('path_variables')->nullable(); // Path variables
            
            $table->string('body_type')->default('none'); // none, json, form-data, x-www-form-urlencoded, raw
            $table->longText('body')->nullable(); // The actual body content or JSON structure
            
            $table->string('auth_type')->default('none'); // none, bearer, basic, apikey
            $table->json('auth_data')->nullable(); // Auth details
            
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('workspaces');
    }
};
