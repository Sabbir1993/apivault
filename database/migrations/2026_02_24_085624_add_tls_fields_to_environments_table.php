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
        Schema::table('environments', function (Blueprint $table) {
            $table->string('tls_cert_path')->nullable();
            $table->string('tls_key_path')->nullable();
            $table->string('tls_passphrase')->nullable();
            $table->string('tls_ca_bundle_path')->nullable();
            $table->boolean('tls_verify')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('environments', function (Blueprint $table) {
            $table->dropColumn([
                'tls_cert_path',
                'tls_key_path',
                'tls_passphrase',
                'tls_ca_bundle_path',
                'tls_verify',
            ]);
        });
    }
};
