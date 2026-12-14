<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * For content an AI wrote: what the automatic checks found (quality_issues)
 * and who decided that it may go online (quality_status). Both stay null on
 * anything written by hand.
 */
trait HasQualityReview
{
    /** Published automatically: every check agreed. */
    public const QUALITY_PASSED = 'passed';

    /** A draft that waits for a person. */
    public const QUALITY_NEEDS_REVIEW = 'needs_review';

    /** Published by a person. */
    public const QUALITY_APPROVED = 'approved';

    protected static function bootHasQualityReview(): void
    {
        // The generators only ever create records. Whoever publishes an
        // existing draft is a person in /admin, and that is the review.
        static::updating(function (self $record) {
            if ($record->isDirty('status')
                && $record->status === 'published'
                && $record->quality_status === self::QUALITY_NEEDS_REVIEW) {
                $record->quality_status = self::QUALITY_APPROVED;
            }
        });
    }

    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', 'draft')
            ->where('quality_status', self::QUALITY_NEEDS_REVIEW);
    }
}
