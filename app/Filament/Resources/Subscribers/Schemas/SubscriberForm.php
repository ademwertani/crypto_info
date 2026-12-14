<?php

namespace App\Filament\Resources\Subscribers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SubscriberForm
{
    /** Read-only — only used by the ViewAction. Subscribers only ever originate from the public signup form. */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('email'),
                        TextInput::make('status'),
                        TextInput::make('locale')
                            ->label('Locale'),
                        TextInput::make('source'),
                        TextInput::make('confirmed_at')
                            ->label('Confirmed at'),
                        TextInput::make('ip')
                            ->label('IP address'),
                    ]),
            ]);
    }
}
