<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityScanResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'collection_id',
        'request_id',
        'user_id',
        'scan_name',
        'target_url',
        'method',
        'scan_date',
        'score',
        'grade',
        'total_tests',
        'passed_tests',
        'failed_tests',
        'critical_count',
        'high_count',
        'medium_count',
        'low_count',
        'owasp_coverage',
        'results_data',
        'remediation_summary',
    ];

    protected $casts = [
        'scan_date' => 'datetime',
        'score' => 'decimal:2',
        'owasp_coverage' => 'array',
        'remediation_summary' => 'array',
    ];

    /**
     * Get the workspace that owns the scan result.
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Get the collection associated with the scan.
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    /**
     * Get the request associated with the scan.
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class);
    }

    /**
     * Get the user who ran the scan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Calculate grade from score.
     */
    public static function calculateGrade(float $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 75) return 'B';
        if ($score >= 60) return 'C';
        if ($score >= 40) return 'D';
        return 'F';
    }

    /**
     * Calculate score from severity counts.
     */
    public static function calculateScore(int $passed, int $total, int $critical, int $high, int $medium, int $low): float
    {
        if ($total <= 0) return 0;
        
        $perHit = 100 / $total;
        $successPoint = $passed * $perHit;
        
        $penalty = ($critical * $perHit * 2) + 
                   ($high * $perHit * 1.5) + 
                   ($medium * $perHit * 1.25) + 
                   ($low * $perHit * 1);
                   
        $score = $successPoint - $penalty;
        
        return max(0, min(100, $score));
    }
}
