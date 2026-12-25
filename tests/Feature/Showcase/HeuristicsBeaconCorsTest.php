<?php

declare(strict_types=1);

namespace Tests\Feature\Showcase;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * This app answers beacons through config/cors.php AND the package's own route
 * middleware. A browser rejects a response carrying two allow-origin values, so
 * the pair is only safe while each header still arrives exactly once.
 */
final class HeuristicsBeaconCorsTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{string, string}> */
    public static function beacons(): iterable
    {
        foreach (['OPTIONS', 'POST'] as $method) {
            foreach (['heuristics/collect', 'heuristics/pixel'] as $path) {
                yield "{$method} {$path}" => [$method, $path];
            }
        }
    }

    #[DataProvider('beacons')]
    public function test_a_credentialed_beacon_from_another_site_gets_one_grant(string $method, string $path): void
    {
        $response = $this->call($method, '/'.$path, server: [
            'HTTP_ORIGIN' => 'https://shop.example.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: '{}');

        $this->assertSame(['https://shop.example.com'], $response->headers->all('access-control-allow-origin'));
        $this->assertSame(['true'], $response->headers->all('access-control-allow-credentials'));
        $this->assertStringContainsString('Origin', implode(', ', $response->headers->all('vary')));
    }
}
