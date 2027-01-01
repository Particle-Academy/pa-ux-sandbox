<?php

use Tests\TestCase;

uses(TestCase::class);

/*
 * The workspace repo around this app is private, and private repos run nothing on
 * GitHub (owner, 2027-01-01). Its two workflows were removed that day. The tests in
 * group `envelope` run on a developer's machine instead.
 */

it('leaves the private workspace repo without GitHub workflows', function () {
    expect(is_file(base_path('../../project.json')))->toBeTrue('this test runs inside the workspace')
        ->and(glob(base_path('../../.github/workflows/*.y*ml')))->toBe([]);
})->group('envelope');
