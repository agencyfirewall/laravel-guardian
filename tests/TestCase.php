<?php

namespace AgencyFirewall\LaravelGuardian\Tests;

use AgencyFirewall\LaravelGuardian\GuardianServiceProvider;
use AgencyFirewall\LaravelGuardian\Reporter;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected Reporter $reporter;

    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, GuardianServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->reporter = new Reporter('/nonexistent/agency-firewall.sock', true, record: true);
        $this->app->instance(Reporter::class, $this->reporter);
    }

    /** The signals sent, decoded. */
    protected function sent(): array
    {
        return array_map(fn (string $datagram) => json_decode($datagram, true), $this->reporter->sent);
    }
}
