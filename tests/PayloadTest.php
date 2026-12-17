<?php

namespace AgencyFirewall\LaravelGuardian\Tests;

use AgencyFirewall\LaravelGuardian\Livewire\Payload;
use AgencyFirewall\LaravelGuardian\Signal;
use PHPUnit\Framework\TestCase;

class PayloadTest extends TestCase
{
    private static function components(array $updates = [], array $calls = []): array
    {
        return [['snapshot' => '{}', 'updates' => $updates, 'calls' => $calls]];
    }

    public function test_what_the_client_sends_is_no_signal(): void
    {
        $updates = [
            'name' => 'Ada',
            'count' => 3,
            'items.1.name' => 'x',
            'form' => ['email' => 'a@b.test', 'tags' => ['a', 'b']],
            // A list of rows with an `s` column (lab of 17 December 2026).
            'sizes' => [['s' => 'M'], ['s' => 'L']],
            'filters.class' => 'premium',
            'photo' => '__rm__',
        ];
        $calls = array_map(fn ($method) => ['method' => $method, 'params' => []], [
            'save', '__dispatch', '__lazyLoad', '__lazyLoadIsland', '_startUpload', '_finishUpload',
            '$set', '$refresh', '$commit', 'gotoPage', 'previousPage', 'update', 'bootstrapTable',
        ]);
        $this->assertNull(Payload::signal(self::components($updates, $calls)));
        $this->assertNull(Payload::signal('not an array'));
    }

    public function test_a_smuggled_synthesizer_is_one_at_any_depth(): void
    {
        $tuple = [[], ['s' => 'clctn', 'class' => 'GuzzleHttp\\Psr7\\FnStream']];
        $this->assertSame(Signal::SynthesizerPayload, Payload::signal(self::components(['items' => $tuple])));
        $nested = ['a' => ['b' => ['c' => ['x', ['s' => 'mdl', 'class' => 'App\\Models\\User']]]]];
        $this->assertSame(Signal::SynthesizerPayload, Payload::signal(self::components($nested)));
    }

    public function test_a_lifecycle_or_magic_method_is_one(): void
    {
        foreach (['mount', 'boot', 'booted', 'hydrate', 'hydrateFoo', 'dehydrate', 'updatingName',
            'updatedName', 'rendering', 'rendered', 'exception', '__construct', '__destruct', '__invoke'] as $method) {
            $this->assertSame(
                Signal::LifecycleCall,
                Payload::signal(self::components([], [['method' => $method, 'params' => []]])),
                $method,
            );
        }
    }
}
