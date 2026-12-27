<?php

use Tests\TestCase;

uses(TestCase::class);

/*
 * The relay takes its session token from an `Authorization: Bearer` header, so it
 * stays out of request addresses, which servers and proxies log. The query form
 * still works for older clients.
 */
const RELAY_TOKEN = 'a-session-token-1234';

function relaySession(): string
{
    test()->postJson('/agent-relay/register', ['session' => 'header-test', 'token' => RELAY_TOKEN])->assertOk();

    return 'header-test';
}

function relayCalls(): array
{
    return [
        'inbox' => ['POST', 'inbox'],
        'outbox' => ['POST', 'outbox'],
        'poll' => ['GET', 'poll?wait=0'],
        'events' => ['GET', 'events'],
        'unregister' => ['POST', 'unregister'],
    ];
}

function relayCall(string $method, string $path, array $headers = [])
{
    $server = ['CONTENT_TYPE' => 'application/json'];
    foreach ($headers as $name => $value) {
        $server['HTTP_'.strtoupper($name)] = $value;
    }

    return test()->call($method, '/agent-relay/'.relaySession().'/'.$path, [], [], [], $server, $method === 'POST' ? '{"jsonrpc":"2.0","method":"ping"}' : null);
}

it('accepts the token in a Bearer header', function (string $method, string $path) {
    expect(relayCall($method, $path, ['authorization' => 'Bearer '.RELAY_TOKEN])->getStatusCode())->toBeLessThan(300);
})->with(relayCalls());

it('still accepts the token in the address from older clients', function (string $method, string $path) {
    $path .= (str_contains($path, '?') ? '&' : '?').'token='.RELAY_TOKEN;

    expect(relayCall($method, $path)->getStatusCode())->toBeLessThan(300);
})->with(relayCalls());

it('answers a refused header with a Bearer challenge, so a client never retries in the address', function (string $method, string $path) {
    relayCall($method, $path, ['authorization' => 'Bearer wrong'])
        ->assertStatus(401)
        ->assertHeader('WWW-Authenticate', 'Bearer');
})->with(relayCalls());

it('refuses an empty, malformed, repeated or conflicting token', function (?string $header, string $query) {
    relayCall('GET', 'poll?wait=0'.$query, $header === null ? [] : ['authorization' => $header])->assertStatus(401);
})->with([
    'none' => [null, ''],
    'empty header, good address' => ['', '&token='.RELAY_TOKEN],
    'other scheme, good address' => ['Basic abc', '&token='.RELAY_TOKEN],
    'two values in one header' => ['Bearer '.RELAY_TOKEN.', Bearer '.RELAY_TOKEN, ''],
    'header and address differ' => ['Bearer '.RELAY_TOKEN, '&token=other'],
    'address token twice' => [null, '&token=other&token='.RELAY_TOKEN],
    'address token as a list' => [null, '&token[]='.RELAY_TOKEN],
]);

it('accepts a header and an address that agree', function () {
    relayCall('GET', 'poll?wait=0&token='.RELAY_TOKEN, ['authorization' => 'bearer '.RELAY_TOKEN])->assertOk();
});
