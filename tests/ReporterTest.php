<?php

namespace AgencyFirewall\LaravelGuardian\Tests;

use AgencyFirewall\LaravelGuardian\Reporter;
use AgencyFirewall\LaravelGuardian\Signal;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class ReporterTest extends TestCase
{
    public function test_one_datagram_reaches_the_socket_and_carries_nothing_of_the_request(): void
    {
        $path = sys_get_temp_dir().'/af-'.bin2hex(random_bytes(4)).'.sock';
        $server = stream_socket_server('udg://'.$path, $code, $message, STREAM_SERVER_BIND);
        $this->assertNotFalse($server, $message);

        try {
            $request = Request::create('https://shop.example.test/livewire/update', 'POST', [
                'components' => [['snapshot' => 'secret snapshot']],
            ], server: ['REMOTE_ADDR' => '173.245.48.1', 'SERVER_NAME' => 'shop.example.test']);
            $request->headers->set('Host', 'chosen-by-the-visitor.example');
            $request->headers->set('CF-Connecting-IP', '198.51.100.4');
            $request->headers->set('Cookie', 'laravel_session=secret');
            (new Reporter($path))->report(Signal::LockedProperty, $request);

            $datagram = stream_socket_recvfrom($server, 2048);
            $this->assertLessThan(512, strlen($datagram));
            $this->assertStringNotContainsString('secret', $datagram);
            $this->assertSame([
                'v' => 1,
                'signal' => 'locked_property',
                'site' => 'shop.example.test',
                'remote_addr' => '173.245.48.1',
                'forwarded_for' => null,
                'cf_connecting_ip' => '198.51.100.4',
            ], json_decode($datagram, true));
        } finally {
            fclose($server);
            @unlink($path);
        }
    }

    public function test_without_a_guardian_nothing_happens(): void
    {
        $reporter = new Reporter('/nonexistent/agency-firewall.sock');
        $reporter->report(Signal::Checksum, Request::create('/'));
        $this->assertFalse($reporter->reachable());
    }

    public function test_a_host_symfony_refuses_never_breaks_the_request(): void
    {
        $reporter = new Reporter('/nonexistent/agency-firewall.sock', record: true);
        $request = Request::create('/livewire/update', 'POST');
        $request->server->remove('SERVER_NAME');
        $request->headers->set('Host', 'bad host\x00');
        $reporter->report(Signal::LifecycleCall, $request);
        $this->assertSame([], $reporter->sent);

        $request->server->set('SERVER_NAME', 'shop.example.test');
        $reporter->report(Signal::LifecycleCall, $request);
        $this->assertSame('shop.example.test', json_decode($reporter->sent[0], true)['site']);
    }

    public function test_behind_a_local_proxy_the_forwarded_address_is_sent(): void
    {
        $reporter = new Reporter('/nonexistent/agency-firewall.sock', record: true);
        $request = Request::create('/livewire/update', 'POST', server: ['REMOTE_ADDR' => '127.0.0.1']);
        $request->headers->set('X-Forwarded-For', '203.0.113.50, 198.51.100.4');
        $reporter->report(Signal::Checksum, $request);

        $direct = Request::create('/livewire/update', 'POST', server: ['REMOTE_ADDR' => '198.51.100.9']);
        $direct->headers->set('X-Forwarded-For', '203.0.113.50');
        $reporter->report(Signal::Checksum, $direct);

        $this->assertSame('198.51.100.4', json_decode($reporter->sent[0], true)['forwarded_for']);
        $this->assertNull(json_decode($reporter->sent[1], true)['forwarded_for'], 'only behind a proxy of this server');
    }
}
