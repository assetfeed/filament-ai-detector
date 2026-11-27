<?php

namespace AssetFeed\FilamentAiDetector;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentAiDetectorServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-ai-detector';

    public static string $viewNamespace = 'filament-ai-detector';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews(static::$viewNamespace);
    }

    public function packageBooted(): void
    {
        FilamentAsset::register([
            AlpineComponent::make('ai-detection', __DIR__.'/../dist/ai-detection.js'),
            Css::make('ai-detector', __DIR__.'/../dist/ai-detector.css'),
        ], 'assetfeed/filament-ai-detector');
    }
}
