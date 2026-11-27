<?php


// GENERATED from particle-academy/fancy-connector-core — php/src/SetupRenderException.php
// Do not edit here. Fix it in the package and re-run `node scripts/vendor.mjs --target <this directory>` there;
// a test fails the build when this copy and the package disagree.
declare(strict_types=1);

namespace FancyFlow\Nodes\Connector;

use RuntimeException;

/** A setup step that cannot be rendered for this app, refused BY NAME (Setup::REASONS). */
final class SetupRenderException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        string $message,
    ) {
        parent::__construct($message);
    }
}
