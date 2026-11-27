<?php

namespace AssetFeed\FilamentAiDetector\Tests\Feature;

use AssetFeed\FilamentAiDetector\AiDetectionEntry;
use AssetFeed\FilamentAiDetector\Detector;
use AssetFeed\FilamentAiDetector\ResultStore;
use AssetFeed\FilamentAiDetector\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Workbench\App\Filament\Resources\PostResource\Pages\ViewPost;
use Workbench\App\Filament\Resources\ScopedPostResource\Pages\ViewScopedPost;

/**
 * The check as the browser makes it: the View page's Livewire component, callSchemaComponentMethod(<entry key>, 'check').
 */
class CheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->signIn();
    }

    private function page(int $id, string $class = ViewPost::class): Testable
    {
        return Livewire::test($class, ['record' => $id]);
    }

    private function entry(int $id, string $name = 'body'): AiDetectionEntry
    {
        return $this->page($id)->instance()->getSchemaComponent("infolist.{$name}");
    }

    /**
     * @return array<string, mixed>
     */
    private function check(Testable $page, string $entry = 'body'): array
    {
        $page->call('callSchemaComponentMethod', "infolist.$entry", 'check');

        return $page->effects['returns'][0] ?? [];
    }

    public function test_it_checks_stores_and_returns_the_state(): void
    {
        Http::fake(['detector.test/*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $state = $this->check($this->page($post->id));

        $this->assertSame('ok', $state['status']);
        $this->assertFalse($state['stale']);
        $this->assertSame([0, 1], $state['windows'][0]['paragraphs']);
        $this->assertSame(['First paragraph.'], $state['lines']);
        Http::assertSent(fn (Request $request) => $request->header('X-Api-Token') === ['test-key'] && $request['text'] === 'First paragraph.');
        $this->assertFalse(app(ResultStore::class)->state($post, 'body', $post->body)['stale']);
    }

    public function test_a_page_load_shows_the_stored_result_and_an_edit_makes_it_stale(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $this->check($this->page($post->id));
        Http::assertSentCount(1);

        // The next visit: the result is in the page, no request is made.
        $this->assertSame('ok', $this->entry($post->id)->aiState()['status']);
        Http::assertSentCount(1);

        $post->update(['body' => '<p>Edited.</p>']);
        $store = app(ResultStore::class)->state($post->fresh(), 'body', '<p>Edited.</p>');

        $this->assertTrue($store['stale']);
        $this->assertSame([], $store['windows']);
        $this->assertTrue($this->entry($post->id)->aiState()['stale']);
        Http::assertSentCount(1);
    }

    public function test_upstream_401_and_402_come_back_as_an_error_message(): void
    {
        $post = $this->makePost();

        Http::fake(['*' => Http::sequence()->push(['success' => false], 401)->push(['success' => false], 402)]);
        $page = $this->page($post->id);

        $this->assertSame(['error' => Detector::message(Detector::ERRORS[401]), 'code' => 401], $this->check($page));
        $this->assertSame(['error' => Detector::message(Detector::ERRORS[402]), 'code' => 402], $this->check($page));
        $this->assertSame('none', app(ResultStore::class)->state($post, 'body', $post->body)['status']);
    }

    public function test_a_missing_key_is_a_401_without_a_request(): void
    {
        Http::fake();
        config(['filament-ai-detector.api_key' => '']);
        $post = $this->makePost();

        $this->assertSame(401, $this->check($this->page($post->id))['code']);
        Http::assertNothingSent();
    }

    public function test_the_text_sent_is_built_from_the_record_not_the_request(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost(['body' => '<h2>Title</h2><p>One<br>two  words</p><ul><li>Item<ul><li>Inner</li></ul></li></ul>']);
        $page = $this->page($post->id);

        // Extra arguments from the browser are not read: the method takes none.
        $page->call('callSchemaComponentMethod', 'infolist.body', 'check', ['spend my credits', 'evil']);
        $state = $page->effects['returns'][0];

        Http::assertSent(fn (Request $request) => $request['text'] === "Title\nOne two words\nItem\nInner");
        $this->assertSame(['Title', 'One two words', 'Item', 'Inner'], $state['lines']);
    }

    public function test_a_plain_text_entry_sends_its_lines(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost(['summary' => "First <b>line</b>\n\n  Second   line "]);

        $this->check($this->page($post->id), 'summary');

        Http::assertSent(fn (Request $request) => $request['text'] === "First <b>line</b>\nSecond line");
    }

    public function test_a_text_over_the_size_cap_is_refused_without_a_request(): void
    {
        Http::fake();
        config(['filament-ai-detector.limits.chars' => 20]);
        $post = $this->makePost(['body' => '<p>'.str_repeat('word ', 10).'</p>']);

        $state = $this->check($this->page($post->id));

        $this->assertSame(413, $state['code']);
        Http::assertNothingSent();
    }

    public function test_an_empty_text_is_too_short_without_a_request(): void
    {
        Http::fake();
        $post = $this->makePost(['body' => '<p> </p>']);

        $this->assertSame('too_short', $this->check($this->page($post->id))['status']);
        Http::assertNothingSent();
    }

    public function test_the_throttle_stops_checks_over_the_allowance(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        config(['filament-ai-detector.throttle' => '2,1']);
        $page = $this->page($this->makePost()->id);

        $this->assertSame('ok', $this->check($page)['status']);
        $this->assertSame('ok', $this->check($page)['status']);
        $this->assertSame(429, $this->check($page)['code']);
        Http::assertSentCount(2);
    }

    public function test_a_null_throttle_turns_the_limit_off(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        config(['filament-ai-detector.throttle' => null]);
        $page = $this->page($this->makePost()->id);

        foreach (range(1, 15) as $ignored) {
            $this->assertSame('ok', $this->check($page)['status']);
        }
    }

    public function test_a_record_the_resource_scopes_out_cannot_be_checked(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $hidden = $this->makePost(['title' => 'hidden']);
        $shown = $this->makePost(['title' => 'shown']);

        $this->assertSame('ok', $this->check($this->page($shown->id, ViewScopedPost::class))['status']);
        Http::assertSentCount(1);

        // The View page of the scoped resource does not open for the hidden record, so nothing can be checked there...
        try {
            $this->page($hidden->id, ViewScopedPost::class)->assertNotFound();
        } catch (ModelNotFoundException) {
            // Livewire 3 (Filament 4) rethrows the 404 instead of answering with it.
            $this->addToAssertionCount(1);
        }

        // ...and the check itself asks the resource again: a page that was open when the scope changed gets a 404.
        $page = $this->page($shown->id, ViewScopedPost::class);
        $shown->update(['title' => 'hidden']);
        $page->call('callSchemaComponentMethod', 'infolist.body', 'check')->assertStatus(404);
        Http::assertSentCount(1);
    }
    public function test_an_entry_the_page_does_not_have_does_nothing(): void
    {
        Http::fake();
        $post = $this->makePost();

        $page = $this->page($post->id);
        $page->call('callSchemaComponentMethod', 'infolist.title', 'check'); // a TextEntry: no such method
        $page->call('callSchemaComponentMethod', 'infolist.nope', 'check');

        $this->assertNull($page->effects['returns'][0] ?? null);
        Http::assertNothingSent();
    }

    public function test_two_attributes_of_one_record_keep_their_own_results(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();
        $page = $this->page($post->id);

        $this->check($page, 'body');

        $store = app(ResultStore::class);

        $this->assertSame('ok', $store->state($post, 'body', $post->body)['status']);
        $this->assertSame('none', $store->state($post, 'summary', $post->summary)['status']);
    }

    public function test_guests_cannot_open_the_page(): void
    {
        auth()->logout();
        $post = $this->makePost();

        $this->get('/admin/posts/'.$post->id)->assertRedirect();
    }

    public function test_the_view_page_renders_the_entry_with_its_assets(): void
    {
        $post = $this->makePost();
        $html = $this->page($post->id)->html();

        $this->assertStringContainsString('aiDetection(', $html);
        $this->assertStringContainsString('infolist.body', $html);
        $this->assertStringContainsString('ai-detection', $html);
        $this->assertStringContainsString('fi-aid', $html);
    }

    public function test_the_plugin_registers_on_the_panel(): void
    {
        $this->assertInstanceOf(\AssetFeed\FilamentAiDetector\AiDetectorPlugin::class, \Filament\Facades\Filament::getPanel('admin')->getPlugin('assetfeed-ai-detector'));
    }
}
