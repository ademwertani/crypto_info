<?php

namespace App\Filament\Support;

use App\Models\Article;
use App\Models\NewsPost;
use Filament\Actions\Action;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

/**
 * The review parts that the News and Blog Articles screens share — see
 * App\Models\Concerns\HasQualityReview for what the statuses mean.
 */
class QualityReview
{
    public static function column(): TextColumn
    {
        return TextColumn::make('quality_status')
            ->label('AI checks')
            ->badge()
            ->formatStateUsing(fn (string $state): string => match ($state) {
                NewsPost::QUALITY_PASSED => 'Passed',
                NewsPost::QUALITY_NEEDS_REVIEW => 'To review',
                NewsPost::QUALITY_APPROVED => 'Approved by a person',
                default => $state,
            })
            ->color(fn (string $state): string => $state === NewsPost::QUALITY_NEEDS_REVIEW ? 'warning' : 'success')
            ->tooltip(fn (NewsPost|Article $record): ?string => $record->quality_issues ? implode("\n", $record->quality_issues) : null)
            // Written by hand: nothing to check.
            ->placeholder('—');
    }

    public static function filter(): Filter
    {
        return Filter::make('awaiting_review')
            ->label('Waiting for review')
            ->query(fn (Builder $query): Builder => $query->awaitingReview());
    }

    /** Asks for confirmation, with the list of issues, when the checks found any. */
    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Publish')
            ->icon(Heroicon::OutlinedEye)
            ->color('success')
            ->visible(fn (NewsPost|Article $record): bool => $record->status !== 'published')
            ->requiresConfirmation()
            ->modalHidden(fn (NewsPost|Article $record): bool => ! self::hasOpenIssues($record))
            ->modalHeading('Publish despite these remarks?')
            ->modalDescription(fn (NewsPost|Article $record): string => implode(' ', $record->quality_issues ?? []))
            ->action(fn (NewsPost|Article $record) => $record->update([
                'status' => 'published',
                'published_at' => $record->published_at ?? now(),
            ]));
    }

    /** Shown at the top of the edit form while the draft waits. */
    public static function callout(): Callout
    {
        return Callout::make('Written by AI, waiting for your review')
            ->description(fn (NewsPost|Article|null $record): string => self::hasOpenIssues($record)
                ? 'The automatic checks found: '.implode(' ', $record->quality_issues)
                : 'The automatic checks found nothing to correct. Read it, then set the status to Published.')
            ->warning()
            ->visible(fn (NewsPost|Article|null $record): bool => $record?->status === 'draft'
                && $record->quality_status === NewsPost::QUALITY_NEEDS_REVIEW)
            ->columnSpanFull();
    }

    private static function hasOpenIssues(NewsPost|Article|null $record): bool
    {
        return $record?->quality_status === NewsPost::QUALITY_NEEDS_REVIEW && filled($record->quality_issues);
    }
}
