<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Splits a comma-separated string into an array of trimmed strings.
 *
 * Supported input types:
 * - array: returned as-is
 * - string: split by separator
 *
 * "published,draft" -> ['published', 'draft']
 */
final class Csv implements CasterInterface
{
    private readonly Explode $split;

    public function __construct(string $separator = ',')
    {
        $this->split = new Explode($separator);
    }

    /** @return ($value is string ? list<string> : array<array-key, mixed>) */
    public function cast(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            return array_map('trim', $this->split->cast($value));
        }

        throw new CasterException($value);
    }
}
