<?php

namespace App\Filament\Resources\News\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Read-only — only ever used by the table's ViewAction (see NewsTable).
 * Rows come exclusively from `app:fetch-news` (CryptoPanic RSS), never
 * hand-created or edited in the admin panel.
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

                        Select::make('sentiment')
                            ->options([
                                'positive' => 'Positive',
                                'neutral' => 'Neutral',
                                'negative' => 'Negative',
                            ]),

                        TextInput::make('published_at')
                            ->label('Published at'),

                        TextInput::make('views_count')
                            ->label('Views'),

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
