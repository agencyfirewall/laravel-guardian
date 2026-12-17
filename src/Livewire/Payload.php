<?php

namespace AgencyFirewall\LaravelGuardian\Livewire;

use AgencyFirewall\LaravelGuardian\Signal;

/**
 * Reads a Livewire update request's `components` for what its own client never sends.
 *
 * - A synthesizer tuple in `updates`: a two-item list whose second item names one of Livewire's
 *   own synthesizers (`{"s": "clctn", ...}`). The client sends plain values there; a list of rows
 *   with an `s` column is told apart by that column's value. A third-party synthesizer key is not
 *   known here.
 * - A lifecycle hook in `calls`: the names Livewire 3 and 4 both refuse to call
 *   (`mount`, `exception`, `hydrate…`, `dehydrate…`, `updating…`, `updated…`), the ones Livewire 4
 *   refuses and Livewire 3 runs (`boot`, `booted`, `rendering`, `rendered`), and PHP's magic
 *   methods (`__construct`…), except the client's own `__dispatch`, `__lazyLoad` and
 *   `__lazyLoadIsland`.
 */
final class Payload
{
    /** Livewire's own synthesizer keys (3.x and 4.x). */
    public const SYNTHESIZERS = [
        'arr', 'cbn', 'clctn', 'elcl', 'elcln', 'elmdl', 'enm', 'fil', 'float',
        'form', 'int', 'mdl', 'std', 'str', 'wrbl',
    ];

    /** Calls the client makes whose name starts with two underscores. */
    private const CLIENT_MAGIC = ['__dispatch', '__lazyLoad', '__lazyLoadIsland'];

    private const LIFECYCLE_EXACT = ['mount', 'exception', 'boot', 'booted', 'rendering', 'rendered'];

    private const LIFECYCLE_PREFIXES = ['hydrate', 'dehydrate', 'updating', 'updated'];

    /** How deep a value of `updates` is read. */
    private const MAX_DEPTH = 16;

    /** The first signal the request carries, or null. */
    public static function signal(mixed $components): ?Signal
    {
        if (! is_array($components)) {
            return null;
        }

        foreach ($components as $component) {
            if (! is_array($component)) {
                continue;
            }

            if (is_array($component['updates'] ?? null)) {
                foreach ($component['updates'] as $value) {
                    if (self::smuggles($value, 0)) {
                        return Signal::SynthesizerPayload;
                    }
                }
            }

            if (is_array($component['calls'] ?? null)) {
                foreach ($component['calls'] as $call) {
                    $method = is_array($call) ? ($call['method'] ?? null) : null;
                    if (is_string($method) && self::isLifecycle($method)) {
                        return Signal::LifecycleCall;
                    }
                }
            }
        }

        return null;
    }

    public static function isLifecycle(string $method): bool
    {
        if (in_array($method, self::LIFECYCLE_EXACT, true)) {
            return true;
        }

        foreach (self::LIFECYCLE_PREFIXES as $prefix) {
            if (str_starts_with($method, $prefix)) {
                return true;
            }
        }

        return str_starts_with($method, '__') && ! in_array($method, self::CLIENT_MAGIC, true);
    }

    private static function smuggles(mixed $value, int $depth): bool
    {
        if (! is_array($value) || $depth > self::MAX_DEPTH) {
            return false;
        }

        if (array_is_list($value) && count($value) === 2 && is_array($value[1])
            && is_string($value[1]['s'] ?? null) && in_array($value[1]['s'], self::SYNTHESIZERS, true)) {
            return true;
        }

        foreach ($value as $item) {
            if (self::smuggles($item, $depth + 1)) {
                return true;
            }
        }

        return false;
    }
}
