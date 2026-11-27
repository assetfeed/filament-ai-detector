<?php

namespace Workbench\App\Filament\Resources\ScopedPostResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Workbench\App\Filament\Resources\ScopedPostResource;

class ListScopedPosts extends ListRecords
{
    protected static string $resource = ScopedPostResource::class;
}
