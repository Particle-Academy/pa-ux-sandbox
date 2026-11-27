<?php


// GENERATED from particle-academy/fancy-connector-core — php/src/FormFieldJsonException.php
// Do not edit here. Fix it in the package and re-run `node scripts/vendor.mjs --target <this directory>` there;
// a test fails the build when this copy and the package disagree.
declare(strict_types=1);

namespace FancyFlow\Nodes\Connector;

use InvalidArgumentException;

/**
 * A form-field-json body that could not be read, refused BY NAME. `reason` is
 * one of `missing-field`, `duplicate-field`, `bad-encoding` and `not-json`,
 * the same strings `FormFieldJsonError.reason` carries in TypeScript.
 */
final class FormFieldJsonException extends InvalidArgumentException
{
    public function __construct(
        public readonly string $reason,
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
