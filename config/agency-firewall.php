<?php

return [
    /*
     * Turns the package off without removing it.
     */
    'enabled' => env('AGENCY_FIREWALL_ENABLED', true),

    /*
     * The Guardian's socket on this server. Each signal is one datagram, sent without waiting:
     * when no Guardian listens, nothing happens.
     */
    'socket' => env('AGENCY_FIREWALL_SOCKET', '/run/agency-firewall-access/nginx.sock'),

    /*
     * Refuse (403) a Livewire update that smuggles a synthesizer or calls a lifecycle method,
     * before Livewire reads it.
     */
    'refuse' => env('AGENCY_FIREWALL_REFUSE', true),
];
