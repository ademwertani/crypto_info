<?php

namespace App\Filament\Resources\News;

use App\Filament\Resources\News\Pages\ListNews;
use App\Filament\Resources\News\Schemas\NewsForm;
use App\Filament\Resources\News\Tables\NewsTable;
use App\Models\News;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Read-only admin view onto the `news` table, fed every 30 min by
 * `app:fetch-news` (CryptoPanic RSS) — previously collected with zero
 * visibility anywhere (no route, no view, no admin page referenced it).
 * Deliberately separate from NewsPostResource (labelled "News", Editorial
 * group): that one is the hand-curated/AI-drafted content actually served
 * on /news, this one is the raw ingested feed behind it — different data,
 * different lifecycle, kept in its own "Data Feeds" group to avoid
 * confusing the two in the sidebar.
 */
class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static ?string $slug = 'news-feed';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRss;

    protected static string|UnitEnum|null $navigationGroup = 'Data Feeds';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'RSS News Feed';

    protected static ?string $modelLabel = 'RSS News Item';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return NewsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNews::route('/'),
        ];
    }
}
