<?php


// GENERATED from particle-academy/fancy-connector-core — php/src/PubSubPushException.php
// Do not edit here. Fix it in the package and re-run `node scripts/vendor.mjs --target <this directory>` there;
// a test fails the build when this copy and the package disagree.
declare(strict_types=1);

namespace FancyFlow\Nodes\Connector;

use InvalidArgumentException;

/**
 * A Pub/Sub push body that could not be read, refused BY NAME. `reason` is one
 * of `not-json`, `missing-message`, `missing-data`, `bad-encoding` and
 * `data-not-json`, the same strings `PubSubPushError.reason` carries in
 * TypeScript.
 */
final class PubSubPushException extends InvalidArgumentException
{
    public function __construct(
        public readonly string $reason,
        string $message,
    ) {
        parent::__construct($message);
    }
}
