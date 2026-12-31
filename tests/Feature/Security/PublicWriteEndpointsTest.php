<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Every address that takes data from somebody who is NOT signed in, with what
 * keeps it safe.
 *
 * A document, a graph or a form a stranger sends is hostile input. The deck
 * export once accepted any picture address in a deck and nobody had asked what
 * a stranger could put there. So a new public write address fails here until
 * somebody has asked, and written the answer down with the test that proves it.
 *
 * Before adding a line: send the address a file path, a `file://` and an
 * internal web address in every field that names something, and an oversized
 * body. Then name the test that does so.
 */
const PUBLIC_WRITE_ENDPOINTS = [
    // Documents: the body is a whole document written by the sender.
    'dark-slide/export' => 'Documents/DocumentExportTest: only pictures sent inside the deck are used',
    'holy-sheet/export' => 'Documents/DocumentExportTest: the writer opens no address named in a workbook',
    'last-word/export' => 'Documents/DocumentExportTest: the writer takes only data: pictures',
    'packages/fancy-template-ui/preview' => 'Form Request bounds the input, throttled; the PDF writer takes only data: pictures',

    // Relay between a visitor and their own agent: frames are passed on, never run.
    'agent-relay/register' => 'mints a session; relay tests',
    'agent-relay/{session}/inbox' => 'needs the session token',
    'agent-relay/{session}/outbox' => 'needs the session token',
    'agent-relay/{session}/unregister' => 'needs the session token',
    'whiteboard-share/register' => 'alias of agent-relay/register',
    'whiteboard-share/{session}/inbox' => 'alias of agent-relay',
    'whiteboard-share/{session}/outbox' => 'alias of agent-relay',
    'whiteboard-share/{session}/unregister' => 'alias of agent-relay',
    'mcp' => 'public by design; read tools, and write tools need a showcase key',

    // The learner is resolved in the controller, which answers 401 without one.
    'api/courses/attempts/{attempt}/submit' => 'learner owns the attempt',
    'api/courses/enrollments' => 'needs a learner',
    'api/courses/enrollments/{enrollment}' => 'learner owns the enrolment',
    'api/courses/enrollments/{enrollment}/certificate' => 'learner owns the enrolment',
    'api/courses/enrollments/{enrollment}/lessons/{lesson}/complete' => 'learner owns the enrolment',
    'api/courses/enrollments/{enrollment}/tests/{test}/attempts' => 'learner owns the enrolment',

    // Consent and data requests, throttled.
    'fancy-compliance/consent' => 'throttled',
    'fancy-compliance/consent/withdraw' => 'throttled',
    'fancy-compliance/erasure' => 'throttled; acts on the visitor itself',
    'fancy-compliance/erasure/{erasure}/cancel' => 'throttled; acts on the visitor itself',
    'fancy-compliance/exports' => 'throttled; acts on the visitor itself',

    // Signed by the sender.
    'stripe/webhook' => 'Stripe signature',
    'webhooks/github' => 'HMAC signature',
    'storage/{path}' => 'signed URL from the framework',

    // Small fixed bodies.
    'auth/logout' => 'no input',
    'broadcasting/auth' => 'channel rules',
    'dev-login' => 'local only, never registered in production',
    'login' => 'redirects',
    'fancy-tui/session' => 'throttled',
    'features/security/captcha' => 'throttled and behind the captcha',
    'heuristics/collect' => 'throttled, site key',
    'heuristics/pixel' => 'throttled, site key',
];

/** Registered only on a developer's machine, so not always there. */
const LOCAL_WRITE_ENDPOINTS = ['_boost/browser-logs', 'dev-login'];

/** @return list<string> */
function publicWriteUris(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteInstance $route): bool => array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']) !== [])
        ->reject(function (RouteInstance $route): bool {
            foreach (Route::gatherRouteMiddleware($route) as $middleware) {
                if (! is_string($middleware)) {
                    continue;
                }
                $class = explode(':', $middleware)[0];
                if (in_array(class_basename($class), ['Authenticate', 'Authorize', 'AuthorizeCourseAdmin'], true)) {
                    return true;
                }
            }

            return false;
        })
        ->map(fn (RouteInstance $route): string => $route->uri())
        ->unique()->sort()->values()->all();
}

test('every address that takes data without a login has been reviewed', function (): void {
    $unreviewed = array_diff(publicWriteUris(), array_keys(PUBLIC_WRITE_ENDPOINTS), LOCAL_WRITE_ENDPOINTS);

    expect(array_values($unreviewed))->toBe([]);
});

test('the reviewed list names no address that is gone', function (): void {
    $gone = array_diff(array_keys(PUBLIC_WRITE_ENDPOINTS), publicWriteUris(), LOCAL_WRITE_ENDPOINTS);

    expect(array_values($gone))->toBe([]);
});

test('the check sees a public write address, and not one behind a login', function (): void {
    Route::post('probe/open', fn (): string => '')->middleware('web');
    Route::post('probe/closed', fn (): string => '')->middleware(['web', 'auth']);

    expect(publicWriteUris())->toContain('probe/open')->not->toContain('probe/closed');
});
