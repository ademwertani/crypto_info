<?php

namespace App\Filament\Resources\News\Tables;

use App\Exceptions\GroqApiException;
use App\Exceptions\NewsPostGenerationException;
use App\Filament\Resources\NewsPosts\NewsPostResource;
use App\Models\News;
use App\Services\NewsPipelineService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class NewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('post:id,title,slug,status'))
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(60)
                    ->tooltip(fn (News $record): string => $record->title),

                TextColumn::make('source')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => News::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        News::STATUS_PROCESSED => 'success',
                        News::STATUS_PENDING => 'info',
                        News::STATUS_FAILED => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (News $record): ?string => $record->status_reason)
                    ->wrap(),

                TextColumn::make('post.status')
                    ->label('Article')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'published' ? 'success' : 'warning')
                    ->url(fn (News $record): ?string => $record->post ? NewsPostResource::getUrl('edit', ['record' => $record->post]) : null)
                    ->placeholder('—'),

                TextColumn::make('published_at')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),

                TextColumn::make('attempts')
                    ->label('Failed attempts')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('sentiment')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'positive' => 'success',
                        'negative' => 'danger',
                        default => 'gray',
                    })
                    // RSS feeds don't carry one: only rows from the former
                    // CryptoPanic API can have a value.
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(News::STATUSES)
                    ->multiple(),

                SelectFilter::make('source')
                    ->options(fn (): array => News::query()->distinct()->orderBy('source')->pluck('source', 'source')->filter()->all()),

                SelectFilter::make('sentiment')
                    ->options([
                        'positive' => 'Positive',
                        'neutral' => 'Neutral',
                        'negative' => 'Negative',
                    ]),
            ])
            ->recordActions([
                self::writeAction(),

                ActionGroup::make([
                    Action::make('source')
                        ->label('Open original')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (News $record): string => $record->url, shouldOpenInNewTab: true),

                    ViewAction::make(),

                    Action::make('hide')
                        ->label('Hide from the site')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->visible(fn (News $record): bool => $record->status !== News::STATUS_HIDDEN)
                        ->action(fn (News $record) => self::hide($record)),

                    Action::make('unhide')
                        ->label('Show again')
                        ->icon(Heroicon::OutlinedEye)
                        ->visible(fn (News $record): bool => $record->status === News::STATUS_HIDDEN)
                        ->action(fn (News $record) => $record->update([
                            'status' => $record->news_post_id ? News::STATUS_PROCESSED : News::STATUS_PENDING,
                            'status_reason' => null,
                        ])),

                    // A deleted item comes back with the next import while
                    // it is still in the feed. Hiding is what lasts.
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('hideSelected')
                        ->label('Hide from the site')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (Collection $records) => $records->each(fn (News $record) => self::hide($record)))
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** The same steps as news:generate, for one item and without waiting for quotas. */
    private static function writeAction(): Action
    {
        return Action::make('write')
            ->label('Write article')
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn (News $record): bool => $record->news_post_id === null && $record->status !== News::STATUS_HIDDEN)
            ->requiresConfirmation()
            ->modalDescription('The AI writes an article from this headline and checks it against the source. It goes online if every check passes, otherwise it becomes a draft for you to review. This takes a few seconds.')
            ->action(function (News $record, NewsPipelineService $pipeline) {
                try {
                    $item = $pipeline->process($record, patient: false);
                } catch (NewsPostGenerationException|GroqApiException $e) {
                    // Not counted as one of the item's attempts: those are
                    // for the unattended runs.
                    Notification::make()->title('No article was written')->body($e->getMessage())->danger()->persistent()->send();

                    return;
                }

                $notification = Notification::make();

                match (true) {
                    $item->status === News::STATUS_SKIPPED => $notification->title('Not written')->body($item->status_reason)->warning(),
                    $item->post->status === 'published' => $notification->title('Published')->body($item->post->title)->success(),
                    default => $notification->title('Draft ready for review')->body($item->post->quality_issues[0] ?? null)->warning(),
                };

                if ($item->post !== null) {
                    $notification->actions([
                        Action::make('open')->label('Open the article')->url(NewsPostResource::getUrl('edit', ['record' => $item->post])),
                    ]);
                }

                $notification->send();
            });
    }

    private static function hide(News $record): void
    {
        $record->update(['status' => News::STATUS_HIDDEN, 'status_reason' => 'Hidden in the admin panel.']);
    }
}
