<?php

namespace AgencyFirewall\LaravelGuardian;

use Illuminate\Http\Request;

/**
 * Sends one signal to the Guardian on this server: one JSON datagram on its Unix socket, without
 * waiting. Nothing the request carried is sent, only the signal, the host, the connection's own
 * address and Cloudflare's header (which the Guardian believes only from Cloudflare's networks).
 * A missing socket, a Guardian that does not listen or a full queue changes nothing for the
 * request; a lost datagram is lost.
 */
class Reporter
{
    /** @var list<string> The datagrams sent during this process, for tests. */
    public array $sent = [];

    public function __construct(
        private readonly string $socket,
        private readonly bool $enabled = true,
        private readonly bool $record = false,
    ) {}

    public function report(Signal $signal, Request $request): void
    {
        if (! $this->enabled) {
            return;
        }

        // A report never changes what the request gets, whatever goes wrong here.
        try {
            $this->send($signal, $request);
        } catch (\Throwable) {
        }
    }

    /** Whether the socket is there and this process may write to it. */
    public function reachable(): bool
    {
        return file_exists($this->socket) && is_writable($this->socket);
    }

    public function socket(): string
    {
        return $this->socket;
    }

    private function send(Signal $signal, Request $request): void
    {
        $remote = $request->server('REMOTE_ADDR');
        $remote = is_string($remote) ? $remote : '';
        $datagram = json_encode([
            'v' => 1,
            'signal' => $signal->value,
            'site' => substr(self::site($request), 0, 253),
            // The connection's own address, never one a trusted proxy setting chose.
            'remote_addr' => $remote,
            // Behind a proxy on this server (Nginx before Octane, say): the address it forwarded,
            // which the Guardian believes only from a connection of this server.
            'forwarded_for' => self::loopback($remote) ? self::forwarded($request) : null,
            'cf_connecting_ip' => self::header($request, 'CF-Connecting-IP'),
        ], JSON_UNESCAPED_SLASHES);

        if ($datagram === false) {
            return;
        }

        if ($this->record) {
            $this->sent[] = $datagram;

            return;
        }

        $this->write($datagram);
    }

    /**
     * The site as Nginx names it (`SERVER_NAME`, its `$server_name`), which the visitor cannot
     * choose; the Host header only where the server does not set it.
     */
    private static function site(Request $request): string
    {
        $name = $request->server('SERVER_NAME');

        return is_string($name) && $name !== '' ? $name : $request->getHost();
    }

    private function write(string $datagram): void
    {
        if (! file_exists($this->socket)) {
            return;
        }

        $client = @stream_socket_client('udg://'.$this->socket, $code, $message, 0.05);
        if ($client === false) {
            return;
        }

        stream_set_blocking($client, false);
        @fwrite($client, $datagram);
        fclose($client);
    }

    private static function loopback(string $address): bool
    {
        return $address === '::1' || str_starts_with($address, '127.') || str_starts_with($address, '::ffff:127.');
    }

    /** The last address of `X-Forwarded-For`, the one the proxy added, or `X-Real-IP`. */
    private static function forwarded(Request $request): ?string
    {
        $chain = $request->headers->get('X-Forwarded-For');
        if (is_string($chain) && $chain !== '') {
            $parts = explode(',', $chain);
            $last = trim((string) end($parts));

            return $last !== '' && strlen($last) <= 45 ? $last : null;
        }

        return self::header($request, 'X-Real-IP');
    }

    private static function header(Request $request, string $name): ?string
    {
        $value = $request->headers->get($name);

        return is_string($value) && $value !== '' && strlen($value) <= 45 ? $value : null;
    }
}
