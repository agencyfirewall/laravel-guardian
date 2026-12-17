<?php

namespace AgencyFirewall\LaravelGuardian\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class Counter extends Component
{
    public int $count = 0;

    #[Locked]
    public int $owner = 1;

    public function increment(): void
    {
        $this->count++;
    }

    public function render(): string
    {
        return '<div>{{ $count }}</div>';
    }
}

class LivewireTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Livewire::component('counter', Counter::class);
        Route::get('/counter', fn () => Blade::render('<livewire:counter />'))->middleware('web');
    }

    /** The snapshot the page gives, as a browser would read it. */
    private function snapshot(): array
    {
        $html = $this->get('/counter')->assertOk()->getContent();
        preg_match('/wire:snapshot="([^"]+)"/', $html, $match);

        return json_decode(htmlspecialchars_decode($match[1]), true);
    }

    private function update(array $snapshot, array $updates = [], array $calls = [], string $ip = '203.0.113.7')
    {
        $path = app('livewire')->getUpdateUri();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(['X-Livewire' => '1'])
            ->postJson($path, [
                '_token' => csrf_token(),
                'components' => [[
                    'snapshot' => json_encode($snapshot),
                    'updates' => $updates,
                    'calls' => $calls,
                ]],
            ]);
    }

    public function test_an_ordinary_update_passes_and_sends_nothing(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $response = $this->update($this->snapshot(), ['count' => 5], [['method' => 'increment', 'params' => []]]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([], $this->sent());
    }

    public function test_a_lifecycle_call_is_refused_before_livewire_and_reported(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $response = $this->update($this->snapshot(), [], [['method' => 'mount', 'params' => []]]);
        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame([[
            'v' => 1,
            'signal' => 'lifecycle_call',
            'site' => 'localhost',
            'remote_addr' => '203.0.113.7',
            'forwarded_for' => null,
            'cf_connecting_ip' => null,
        ]], $this->sent());
    }

    public function test_a_smuggled_synthesizer_is_refused(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $tuple = [[], ['s' => 'clctn', 'class' => 'GuzzleHttp\\Psr7\\FnStream']];
        $this->assertSame(403, $this->update($this->snapshot(), ['count' => $tuple])->getStatusCode());
        $this->assertSame('synthesizer_payload', $this->sent()[0]['signal']);
    }

    public function test_an_edited_snapshot_is_reported_whatever_livewire_answers(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $snapshot = $this->snapshot();
        $snapshot['data']['count'] = 99;
        $this->assertContains($this->update($snapshot)->getStatusCode(), [419, 500]);
        $this->assertSame('checksum', $this->sent()[0]['signal']);
    }

    public function test_a_locked_property_is_reported(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->assertContains($this->update($this->snapshot(), ['owner' => 2])->getStatusCode(), [419, 500]);
        $this->assertSame('locked_property', $this->sent()[0]['signal']);
    }

    public function test_turned_off_it_sends_nothing(): void
    {
        $reporter = new \AgencyFirewall\LaravelGuardian\Reporter('/nonexistent', false, record: true);
        $reporter->report(\AgencyFirewall\LaravelGuardian\Signal::Checksum, request());
        $this->assertSame([], $reporter->sent);
    }
}
