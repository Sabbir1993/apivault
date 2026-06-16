<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates the security_scan_results table to store AI penetration test results
     */
    public function up(): void
    {
        Schema::create('security_scan_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->onDelete('cascade');
            $table->foreignId('collection_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('request_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Scan metadata
            $table->string('scan_name')->nullable();
            $table->string('target_url')->nullable();
            $table->string('method')->nullable();
            $table->timestamp('scan_date');
            
            // Scoring
            $table->decimal('score', 5, 2)->default(100); // 0-100 score
            $table->string('grade', 2)->default('A'); // A, B, C, D, F
            
            // Test counts
            $table->integer('total_tests')->default(0);
            $table->integer('passed_tests')->default(0);
            $table->integer('failed_tests')->default(0);
            
            // Severity counts
            $table->integer('critical_count')->default(0);
            $table->integer('high_count')->default(0);
            $table->integer('medium_count')->default(0);
            $table->integer('low_count')->default(0);
            
            // OWASP coverage (JSON: {"A01": {tested: 5, passed: 4}, ...})
            $table->json('owasp_coverage')->nullable();
            
            // Full results data (compressed JSON)
            $table->longText('results_data')->nullable();
            
            // Remediation summary
            $table->json('remediation_summary')->nullable();
            
            $table->timestamps();
            
            // Indexes for common queries
            $table->index(['workspace_id', 'scan_date']);
            $table->index(['user_id', 'scan_date']);
            $table->index(['collection_id', 'scan_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_scan_results');
    }
};
