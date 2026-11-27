<?php

namespace AssetFeed\FilamentAiDetector;

use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * The plugin of the AI detector, registered on a panel the usual Filament way:
 *
 *     $panel->plugin(AiDetectorPlugin::make())
 *
 * The assets, views and translations are registered by the package's service provider, so AiDetectionEntry works on
 * any panel; the plugin is where panel-level options would go.
 */
class AiDetectorPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return filament(app(static::class)->getId());
    }

    public function getId(): string
    {
        return 'assetfeed-ai-detector';
    }

    public function register(Panel $panel): void
    {
        // ponytail: nothing to add to the panel; assets and views are registered by the service provider.
    }

    public function boot(Panel $panel): void
    {
    }
}
