<?php

namespace App\Filament\Resources\NewsPosts\Schemas;

use App\Filament\Support\QualityReview;
use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class NewsPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                QualityReview::callout(),

                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, callable $set, $get) {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug($state));
                                }
                            })
                            ->columnSpanFull(),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(NewsPost::class, 'slug', ignoreRecord: true)
                            ->helperText('Used in the public URL: /news/your-slug'),

                        Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'published' => 'Published',
                            ])
                            ->required()
                            ->default('draft')
                            ->native(false),

                        DateTimePicker::make('published_at')
                            ->label('Display date')
                            ->helperText('The date shown on the site. Pick a future date to schedule the post — it stays hidden until then, even if Published.')
                            ->default(now())
                            ->required(),

                        Select::make('category')
                            ->options(array_combine(NewsPost::CATEGORIES, array_map('ucfirst', NewsPost::CATEGORIES)))
                            ->default('market')
                            ->native(false)
                            ->helperText('Powers the /news/archive filter and the card badge.'),

                        TextInput::make('author_name')
                            ->label('Byline')
                            ->maxLength(255)
                            ->default('CryptoInfo Editorial Team')
                            ->columnSpanFull(),

                        Textarea::make('excerpt')
                            ->maxLength(300)
                            ->rows(2)
                            ->helperText('Short summary shown on the News list page (max 300 characters).')
                            ->columnSpanFull(),

                        RichEditor::make('content')
                            ->required()
                            ->columnSpanFull(),

                        TagsInput::make('key_takeaways')
                            ->label('Key takeaways')
                            ->placeholder('Add a bullet, press Enter')
                            ->helperText('2-4 short bullets shown in a callout above the article body.')
                            ->columnSpanFull(),

                        Select::make('coin_slugs')
                            ->label('Related coins')
                            ->multiple()
                            ->searchable()
                            ->options(fn () => Cryptocurrency::query()->orderByDesc('is_active')->orderBy('market_cap_rank')->pluck('name', 'slug'))
                            ->helperText('Powers the related-coins block on the post and the fallback "related posts" match. Auto-filled by news:generate for AI-drafted posts — set by hand for manually written ones.')
                            ->columnSpanFull(),
                    ]),

                Section::make('FAQ')
                    ->description('Optional, hand-written only — never auto-filled for AI-drafted posts (see NewsPostGeneratorService), to avoid inventing Q&A about a live event.')
                    ->collapsible()
                    ->collapsed(fn (?NewsPost $record) => blank($record?->faq))
                    ->components([
                        Repeater::make('faq')
                            ->label('')
                            ->default([])
                            ->schema([
                                TextInput::make('q')->label('Question')->required()->maxLength(255),
                                Textarea::make('a')->label('Answer')->required()->rows(2),
                            ])
                            ->columns(1)
                            ->addActionLabel('Add question')
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['q'] ?? null),
                    ]),

                Section::make('SEO')
                    ->columns(2)
                    ->collapsible()
                    ->components([
                        TextInput::make('meta_title')
                            ->maxLength(255)
                            ->helperText('Falls back to the title if left empty.'),

                        TextInput::make('meta_description')
                            ->maxLength(255)
                            ->helperText('Falls back to the excerpt if left empty.'),
                    ]),

                Section::make('Source')
                    ->description('Only set on posts drafted by `news:generate` from a real RSS item — leave blank for hand-written posts.')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed(fn (?NewsPost $record) => blank($record?->source_url))
                    ->components([
                        TextInput::make('source_name')
                            ->maxLength(255),

                        TextInput::make('source_url')
                            ->label('Source URL')
                            ->url()
                            ->maxLength(2048),
                    ]),
            ]);
    }
}
