<?php

namespace App\Filament\Resources\Redirects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('from_path')
                            ->label('Old path')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon(Heroicon::OutlinedArrowLongRight)
                            ->helperText('No domain, no leading slash — e.g. "guides/how-to-buy-bitcoin-a-complete-beginners-guide".'),

                        TextInput::make('to_path')
                            ->label('New path')
                            ->required()
                            ->maxLength(255)
                            ->helperText('The current, real page this should send visitors (and Google) to instead.'),

                        Select::make('status_code')
                            ->label('Type')
                            ->options([
                                301 => '301 — Permanent',
                                302 => '302 — Temporary',
                            ])
                            ->default(301)
                            ->required()
                            ->native(false)
                            ->helperText('301 for a real, permanent content move (the normal case here) — only use 302 if the old page might come back.'),

                        TextInput::make('reason')
                            ->maxLength(255)
                            ->helperText('Optional note for future editors — e.g. "retitled during the buy-assets cluster launch".'),
                    ]),
            ]);
    }
}
