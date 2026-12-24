<?php

declare(strict_types=1);

namespace Componenta\Caster\Text;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Strips HTML/PHP tags from a string.
 *
 * """<b>hello</b>" -> "hello"
 */
final class StripTags implements CasterInterface
{
    public function cast(mixed $value): string
    {
        if (!is_string($value)) {
            throw new CasterException($value);
        }

        return strip_tags($value);
    }
}
