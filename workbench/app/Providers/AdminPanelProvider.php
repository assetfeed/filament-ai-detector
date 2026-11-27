<?php

namespace Workbench\App\Providers;

use AssetFeed\FilamentAiDetector\AiDetectorPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Workbench\App\Filament\Resources\PostResource;
use Workbench\App\Filament\Resources\ScopedPostResource;
use Workbench\App\Http\AutoLogin;

/**
 * The demo panel of the workbench and of the tests: two resources over one table, one of them scoped.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors(['primary' => Color::Amber])
            ->resources([PostResource::class, ScopedPostResource::class])
            ->plugin(AiDetectorPlugin::make())
            // Only the workbench (testbench serve runs on PHP's built-in server) logs the demo user in by itself; the tests act as a user.
            ->middleware(PHP_SAPI === 'cli-server' ? [AutoLogin::class] : [])
            ->persistentMiddleware(PHP_SAPI === 'cli-server' ? [AutoLogin::class] : [])
            ->authMiddleware([Authenticate::class]);
    }
}
