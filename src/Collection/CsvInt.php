<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Scalar\Integer;

final class CsvInt implements CasterInterface
{
    private readonly Explode $split;

    public function __construct(string $separator = ',')
    {
        $this->split = new Explode($separator);
    }

    /** @return array<array-key, int> */
    public function cast(mixed $value): array
    {
        if (is_string($value)) {
            return array_map('intval', $this->split->cast($value));
        }

        if (!is_array($value)) {
            throw new CasterException($value);
        }

        $integer = new Integer();

        return array_map(static fn(mixed $item): int => $integer->cast($item ?? 0), $value);
    }
}
