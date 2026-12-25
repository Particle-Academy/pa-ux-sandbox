<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The ONE place the Fancy Pixel install tag is pinned.
 *
 * Every tag this site hands out names a fixed release and the hash of its
 * browser file, so what runs on somebody else's page is exactly what they
 * copied. PixelTagTest fails when either constant stops matching the installed
 * npm package, which is what makes updating the package update the tag.
 */
final class PixelTag
{
    public const VERSION = '0.7.0';

    public const INTEGRITY = 'sha384-c+AnpcKY7MD12IFjPixecL0+zO7HE8+YgBZwMff76m4VlO8FSXWk/ixsY5oTpzYZ';

    public const SRC = 'https://unpkg.com/@particle-academy/fancy-pixel@'.self::VERSION.'/dist/fancy-pixel.global.min.js';

    /** The attributes every tag starts with; `crossorigin` is what lets a browser check the hash. */
    public const ATTRIBUTES = 'src="'.self::SRC.'" integrity="'.self::INTEGRITY.'" crossorigin="anonymous"';
}
