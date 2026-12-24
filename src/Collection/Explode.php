<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Splits a string by separator without trimming.
 *
 * Usage: "explode" (comma) or "explode:;" (semicolon)
 *
 * "a;b;c" -> ['a','b','c']
 */
final class Explode implements CasterInterface
{
    /** @var non-empty-string */
    private readonly string $separator;

    public function __construct(string $separator = ',')
    {
        if ($separator === '') {
            throw new \InvalidArgumentException('A split separator cannot be empty.');
        }

        $this->separator = $separator;
    }

    /** @return ($value is string ? list<string> : array<array-key, mixed>) */
    public function cast(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value)) {
            throw new CasterException($value);
        }

        if ($value === '') {
            return [];
        }

        return explode($this->separator, $value);
    }
}
