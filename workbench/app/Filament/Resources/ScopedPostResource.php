<?php

namespace Workbench\App\Filament\Resources;

use AssetFeed\FilamentAiDetector\AiDetectionEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Workbench\App\Filament\Resources\ScopedPostResource\Pages\ListScopedPosts;
use Workbench\App\Filament\Resources\ScopedPostResource\Pages\ViewScopedPost;
use Workbench\App\Models\Post;

/**
 * The same posts, with the title "hidden" scoped out.
 */
class ScopedPostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $slug = 'scoped-posts';

    protected static ?string $modelLabel = 'scoped post';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('title', '!=', 'hidden');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([AiDetectionEntry::make('body')->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScopedPosts::route('/'),
            'view' => ViewScopedPost::route('/{record}'),
        ];
    }
}
