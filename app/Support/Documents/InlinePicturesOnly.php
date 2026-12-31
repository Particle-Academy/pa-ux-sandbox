<?php

declare(strict_types=1);

namespace App\Support\Documents;

use DarkSlide\ImageResolver;

/**
 * For decks that anyone can send: a picture's bytes come with the deck or not
 * at all. Every other `src` becomes an empty picture, whatever it names, so the
 * answer never depends on what this server has or can reach.
 */
final class InlinePicturesOnly implements ImageResolver
{
    /** A transparent 1 x 1 PNG. Never null, which would hand the `src` on to the writer. */
    private const EMPTY_PICTURE = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function resolve(string $src): ?string
    {
        $inline = preg_match('/^data:[^;,]+(?:;base64)?,/', $src) === 1;

        return $inline ? null : (string) base64_decode(self::EMPTY_PICTURE, true);
    }
}
