<?php


// GENERATED from particle-academy/fancy-connector-core — php/src/CursorReadException.php
// Do not edit here. Fix it in the package and re-run `node scripts/vendor.mjs --target <this directory>` there;
// a test fails the build when this copy and the package disagree.
declare(strict_types=1);

namespace FancyFlow\Nodes\Connector;

use RuntimeException;

/**
 * A cursor read refused BY NAME. `reason` is one of `cursor-missing`,
 * `cursor-expired`, `cursor-overflow` and `bad-page`, the same strings
 * `CursorReadError.reason` carries in TypeScript. `resyncQuery` is the host's
 * bounded re-list when the caller declared one (Gmail: `newer_than:7d`).
 */
final class CursorReadException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        string $message,
        public readonly ?string $resyncQuery = null,
    ) {
        parent::__construct($message);
    }
}
