<?php

namespace AssetFeed\FilamentAiDetector;

use Closure;
use Filament\Facades\Filament;
use Filament\Infolists\Components\Entry;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Renderless;

/**
 * An infolist entry that shows a text attribute (HTML, or plain text with plainText()) with the AssetFeed AI detector's
 * marks and a bar with a Recheck button.
 *
 *     AiDetectionEntry::make('body')
 *
 * The check runs in this component's #[Exposed] method, called from the browser through the page's own Livewire
 * component: the page's authentication, record scope and tenant apply, and the text is read from the record.
 */
class AiDetectionEntry extends Entry
{
    protected string $view = 'filament-ai-detector::entry';

    protected bool|Closure $isPlainText = false;

    /**
     * The attribute is plain text: its lines become paragraphs, markup is shown as typed.
     */
    public function plainText(bool|Closure $condition = true): static
    {
        $this->isPlainText = $condition;

        return $this;
    }

    public function isPlainText(): bool
    {
        return (bool) $this->evaluate($this->isPlainText);
    }

    /**
     * The text the stored result is compared with: the attribute as the entry resolves it.
     */
    public function textValue(): string
    {
        $state = $this->getState();

        return is_scalar($state) ? (string) $state : '';
    }

    /**
     * The lines the detector gets for the current text, built here, never taken from the browser.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        return $this->isPlainText() ? Lines::fromPlain($this->textValue()) : Lines::fromHtml($this->textValue());
    }

    /**
     * What the entry shows when the page loads: no check yet, or the stored result.
     *
     * @return array<string, mixed>
     */
    public function aiState(): array
    {
        $record = $this->getRecord();

        if (! $record instanceof Model) {
            return ['status' => 'none', 'windows' => []];
        }

        return $this->withLines(app(ResultStore::class)->state($record, $this->getName(), $this->textValue()));
    }

    /**
     * A usable result comes with the lines it numbers: the browser draws marks only if its own lines are the same.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function withLines(array $state): array
    {
        if (($state['status'] ?? null) === 'ok' && ! ($state['stale'] ?? false)) {
            $state['lines'] = $this->lines();
        }

        return $state;
    }

    /**
     * Runs a check for the record this entry shows and returns the new state, or ['error' => message].
     *
     * @return array<string, mixed>
     */
    #[Exposed]
    #[ExposedLivewireMethod]
    #[Renderless]
    public function check(): array
    {
        $record = $this->getRecord();

        abort_unless($record instanceof Model && $record->exists && $this->isVisible(), 404);

        // The record is looked up again through the resource's query, the way the View page does it, so a scope that
        // hides it (or a policy that forbids viewing it) stops the check.
        $page = $this->getLivewire();

        if (method_exists($page, 'getResource')) {
            $resource = $page::getResource();

            abort_unless($resource::getEloquentQuery()->whereKey($record->getKey())->exists(), 404);
            abort_unless($resource::canView($record), 403);
        }

        if ($this->throttled()) {
            return ['error' => Detector::message(Detector::ERRORS[429]), 'code' => 429];
        }

        try {
            // The text comes from the record, not from the request: nobody can send their own text to the detector.
            $state = app(Checker::class)->run($record, $this->getName(), $this->textValue(), $this->lines());
        } catch (DetectorException $e) {
            return ['error' => $e->getMessage(), 'code' => $e->status];
        }

        return $this->withLines($state);
    }

    /**
     * Counts this check against the user's allowance ("attempts,minutes"); true when it is used up.
     */
    private function throttled(): bool
    {
        [$attempts, $minutes] = array_map('intval', explode(',', (string) config('filament-ai-detector.throttle')) + [1 => 1]);

        if ($attempts < 1) {
            return false;
        }

        $key = 'filament-ai-detector:'.(Filament::auth()->id() ?? request()->ip());

        return ! RateLimiter::attempt($key, $attempts, static fn () => true, max(1, $minutes) * 60);
    }
}
