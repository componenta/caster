<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Applies a caster to each element of an array.
 *
 * Usage: "map:int" -> ['1','2'] -> [1,2]
 */
final class Map implements CasterInterface
{
    public function __construct(
        private readonly CasterInterface $caster,
    ) {}

    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        return array_map($this->caster->cast(...), $value);
    }
}
