<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use function Componenta\Array\array_filter_null;

final class WithoutNull implements CasterInterface
{
    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        $filtered = array_filter_null($value);

        return array_is_list($value) ? array_values($filtered) : $filtered;
    }
}
