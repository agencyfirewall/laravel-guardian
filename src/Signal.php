<?php

namespace AgencyFirewall\LaravelGuardian;

/**
 * What the package tells the Guardian about: a request that an unmodified Livewire client never
 * sends. The ids are the Guardian's (`waf.laravel_attacks`).
 */
enum Signal: string
{
    /** A synthesizer tuple smuggled into `updates`: the shape of CVE-2025-54068. */
    case SynthesizerPayload = 'synthesizer_payload';

    /** A snapshot whose checksum does not verify: edited between two requests. */
    case Checksum = 'checksum';

    /** An update of a `#[Locked]` property. */
    case LockedProperty = 'locked_property';

    /** A lifecycle hook or a magic method named in `calls`. */
    case LifecycleCall = 'lifecycle_call';
}
