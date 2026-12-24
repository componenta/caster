<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Checks whether a CSV string (or array) contains a specific value.
 *
 *   "sessions,posts" + needle "sessions" -> true
 *   "posts"          + needle "sessions" -> false
 *   ""               -> false (empty container can't contain anything)
 *
 * Strict on type: non-string / non-array input throws. Use `?csv_contains:...`
 * if the source is nullable.
 */
final class CsvContains implements CasterInterface
{
    private readonly Csv $csv;

    public function __construct(private readonly string $needle, string $separator = ',')
    {
        $this->csv = new Csv($separator);
    }

    public function cast(mixed $value): bool
    {
        if (!is_string($value) && !is_array($value)) {
            throw new CasterException($value);
        }

        return in_array($this->needle, $this->csv->cast($value), true);
    }
}
