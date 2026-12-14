<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Read-only mapping onto Laravel's own `job_batches` table (created by the
 * framework's queue migration, populated by Bus::batch() — see
 * SendMorningNewsletter). Nothing in this app writes to it directly; it
 * exists so the Filament newsletter dashboard can read batch progress
 * through Eloquent instead of raw SQL.
 */
class JobBatch extends Model
{
    protected $table = 'job_batches';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [];

    protected $casts = [
        'total_jobs' => 'integer',
        'pending_jobs' => 'integer',
        'failed_jobs' => 'integer',
        'failed_job_ids' => 'array',
        'options' => 'array',
    ];

    // created_at/finished_at/cancelled_at are raw Unix timestamps in this
    // table (framework's own job_batches schema), not datetime strings.
    // Eloquent's built-in 'timestamp' cast goes the other way (Carbon -> int
    // for storage), so these are read back into Carbon by hand instead.
    public function getCreatedAtAttribute(?int $value): ?Carbon
    {
        return $value !== null ? Carbon::createFromTimestamp($value) : null;
    }

    public function getFinishedAtAttribute(?int $value): ?Carbon
    {
        return $value !== null ? Carbon::createFromTimestamp($value) : null;
    }

    public function getCancelledAtAttribute(?int $value): ?Carbon
    {
        return $value !== null ? Carbon::createFromTimestamp($value) : null;
    }

    /** Batches dispatched by newsletter:send-morning — see SendMorningNewsletter::name(). */
    public function scopeCryptoMorning(Builder $query): Builder
    {
        return $query->where('name', 'like', 'crypto-morning-%');
    }

    public function getProcessedJobsAttribute(): int
    {
        return $this->total_jobs - $this->pending_jobs;
    }

    public function getSuccessfulJobsAttribute(): int
    {
        return $this->processed_jobs - $this->failed_jobs;
    }

    public function getProgressPercentAttribute(): int
    {
        return $this->total_jobs > 0
            ? (int) round($this->processed_jobs / $this->total_jobs * 100)
            : 0;
    }

    public function getIsFinishedAttribute(): bool
    {
        return $this->finished_at !== null;
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function getDurationSecondsAttribute(): ?int
    {
        if (! $this->finished_at || ! $this->created_at) {
            return null;
        }

        return $this->finished_at->diffInSeconds($this->created_at);
    }
}
