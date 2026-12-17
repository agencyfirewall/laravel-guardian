<?php

namespace AgencyFirewall\LaravelGuardian\Console;

use AgencyFirewall\LaravelGuardian\Reporter;
use Illuminate\Console\Command;

/**
 * Says whether the Guardian's socket is there. It sends nothing: the Guardian takes signals from
 * PHP-FPM only, never from the command line.
 */
class TestCommand extends Command
{
    protected $signature = 'agency-firewall:test';

    protected $description = 'Check that the Agency Firewall Guardian can receive this site\'s signals';

    public function handle(Reporter $reporter): int
    {
        if (! config('agency-firewall.enabled')) {
            $this->warn('The package is turned off (AGENCY_FIREWALL_ENABLED).');

            return self::FAILURE;
        }

        if (! file_exists($reporter->socket())) {
            $this->error("No Guardian socket at {$reporter->socket()}: is the Guardian installed on this server?");

            return self::FAILURE;
        }

        if (! $reporter->reachable()) {
            $this->error("The Guardian socket at {$reporter->socket()} is not writable by this account.");

            return self::FAILURE;
        }

        $this->info('The Guardian socket is there. Turn on the rule "Attacks on Laravel" on the WAF page.');

        return self::SUCCESS;
    }
}
