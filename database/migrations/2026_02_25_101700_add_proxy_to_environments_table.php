<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('environments', function (Blueprint $table) {
            $table->string('proxy_url', 2048)->nullable()->after('tls_verify');
            $table->string('proxy_type', 10)->default('http')->after('proxy_url');
            $table->string('proxy_username', 255)->nullable()->after('proxy_type');
            $table->string('proxy_password', 255)->nullable()->after('proxy_username');
            $table->json('proxy_bypass')->nullable()->after('proxy_password');
        });
    }

    public function down(): void
    {
        Schema::table('environments', function (Blueprint $table) {
            $table->dropColumn([
                'proxy_url',
                'proxy_type',
                'proxy_username',
                'proxy_password',
                'proxy_bypass',
            ]);
        });
    }
};
