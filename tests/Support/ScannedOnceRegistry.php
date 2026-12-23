<?php

namespace Tests\Support;

use App\Support\Registry\RegistryItem;
use App\Support\Registry\RegistrySource;

/**
 * The real registry, scanned once per test.
 *
 * Where the sibling repos are on disk, {@see RegistrySource} scans all their
 * source again on every request. That is right while authoring, and it makes a
 * test that requests hundreds of pages take a quarter of an hour.
 */
final class ScannedOnceRegistry extends RegistrySource
{
    /** @var list<RegistryItem>|null */
    private ?array $scanned = null;

    public static function bind(): void
    {
        app()->instance(RegistrySource::class, new self);
    }

    /** @return list<RegistryItem> */
    public function all(): array
    {
        return $this->scanned ??= parent::all();
    }
}
