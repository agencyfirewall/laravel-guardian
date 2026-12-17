<?php

namespace AgencyFirewall\LaravelGuardian\Livewire;

use AgencyFirewall\LaravelGuardian\Reporter;
use AgencyFirewall\LaravelGuardian\Signal;
use Illuminate\Foundation\Http\Events\RequestHandled;

/**
 * Reads the exception Livewire left on the response. Recent Livewire versions neither log nor
 * report an edited snapshot or a locked property (lab of 17 December 2026: silent since 3.8.11 and
 * 4.4.8), but the exception stays on the response on every version tested, whatever the
 * application's exception handler does.
 */
class ResponseListener
{
    private const SIGNALS = [
        'Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException' => Signal::Checksum,
        'Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException' => Signal::LockedProperty,
        'Livewire\Features\SupportLifecycleHooks\DirectlyCallingLifecycleHooksNotAllowedException' => Signal::LifecycleCall,
    ];

    public function __construct(private readonly Reporter $reporter)
    {
    }

    public function handle(RequestHandled $event): void
    {
        $exception = $event->response->exception ?? null;
        if (! $exception instanceof \Throwable) {
            return;
        }

        foreach (self::SIGNALS as $class => $signal) {
            if ($exception instanceof $class) {
                $this->reporter->report($signal, $event->request);

                return;
            }
        }
    }
}
