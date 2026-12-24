<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal;

/**
 * Joins an array into a string with separator.
 *
 * Usage: "implode" (comma) or "implode:;"
 *
 * ['a','b'] -> "a,b"
 */
final class Implode implements CasterInterface
{
    public function __construct(
        private readonly string $separator = ',',
    ) {}

    public function cast(mixed $value): string
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        $parts = [];
        foreach ($value as $item) {
            $parts[] = is_string($item) ? $item : Internal\StringValue::from($item);
        }

        return implode($this->separator, $parts);
    }
}
