<?php

namespace AgencyFirewall\LaravelGuardian\Livewire;

use AgencyFirewall\LaravelGuardian\Reporter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In the `web` group: on Livewire's update route only, refuses (403) an update that smuggles a
 * synthesizer or calls a lifecycle method, before Livewire reads it, and tells the Guardian.
 */
class Guard
{
    public function __construct(
        private readonly Reporter $reporter,
        private readonly bool $refuse = true,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! $request->routeIs('*livewire.update')) {
            return $next($request);
        }

        $signal = Payload::signal($request->input('components'));
        if ($signal === null) {
            return $next($request);
        }

        $this->reporter->report($signal, $request);

        if ($this->refuse) {
            abort(403);
        }

        return $next($request);
    }
}
