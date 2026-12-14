<?php

namespace App\Filament\Resources\News\Schemas;

use App\Models\News;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Read-only — only ever used by the table's ViewAction (see NewsTable).
 * Rows come exclusively from `app:fetch-news` (publishers' RSS feeds),
 * never hand-created or edited in the admin panel.
 */
class NewsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('title'),
                        TextInput::make('source'),

                        TextInput::make('url')
                            ->label('Source URL'),

                        Select::make('status')
                            ->options(News::STATUSES),

                        TextInput::make('status_reason')
                            ->label('Why')
                            ->columnSpanFull(),

                        Select::make('sentiment')
                            ->options([
                                'positive' => 'Positive',
                                'neutral' => 'Neutral',
                                'negative' => 'Negative',
                            ]),

                        TextInput::make('published_at')
                            ->label('Published at'),

                        Textarea::make('summary')
                            ->rows(3)
                            ->columnSpanFull(),

                        Textarea::make('ai_summary')
                            ->label('AI summary')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
