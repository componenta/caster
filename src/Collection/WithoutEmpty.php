<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

use function Componenta\Array\array_where;

/** Drop only null and the empty string. Zero and false carry data. */
final class WithoutEmpty implements CasterInterface
{
    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        $filtered = array_where($value, static fn(mixed $item) => $item !== null && $item !== '');

        return array_is_list($value) ? array_values($filtered) : $filtered;
    }
}
