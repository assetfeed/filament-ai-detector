<?php

namespace AssetFeed\FilamentAiDetector\Tests;

use AssetFeed\FilamentAiDetector\FilamentAiDetectorServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Workbench\App\Models\Post;
use Workbench\App\Models\User;
use Workbench\App\Providers\AdminPanelProvider;

/**
 * Runs the package in the workbench's demo panel (workbench/app): a real Filament panel with a View page per resource.
 */
abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            LivewireServiceProvider::class,
            ActionsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentAiDetectorServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('filament-ai-detector.api_key', 'test-key');
        $app['config']->set('filament-ai-detector.endpoint', 'https://detector.test/checks');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../workbench/database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        RateLimiter::clear('filament-ai-detector:1');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function signIn(): User
    {
        $user = User::create(['name' => 'Tester', 'email' => 'tester@example.com', 'password' => 'x']);
        $this->actingAs($user);

        return $user;
    }

    protected function makePost(array $attributes = []): Post
    {
        return Post::create($attributes + ['title' => 'T', 'body' => '<p>First paragraph.</p>', 'summary' => 'Short summary']);
    }

    /**
     * @return array<string, mixed> a detector answer with one AI window over the first two lines
     */
    protected function okAnswer(array $overrides = []): array
    {
        return ['success' => true, 'data' => array_replace([
            'status' => 'ok',
            'words' => 120,
            'ai_fraction' => 0.62,
            'unsure_fraction' => 0.1,
            'verdict' => 'AI',
            'windows' => [['paragraphs' => [0, 1], 'words' => 80, 'score' => 0.93, 'verdict' => 'AI']],
        ], $overrides)];
    }
}
