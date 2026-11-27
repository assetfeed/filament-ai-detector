<?php

namespace AssetFeed\FilamentAiDetector;

use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Registers the AI detector on a panel:
 *
 *     $panel->plugin(AiDetectorPlugin::make())
 *
 * The assets and translations come with the package; the plugin is the panel's switch for them.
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
