<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal;

/**
 * Removes duplicate values from an array.
 *
 * [1,2,2,3] -> [1,2,3]
 */
final class Unique implements CasterInterface
{
    /** @return list<mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        $seen = [];
        $unique = [];
        foreach ($value as $item) {
            // Integer keys and their canonical decimal strings compare equally under SORT_STRING.
            $key = is_int($item) || is_string($item) ? $item : Internal\StringValue::from($item);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $item;
            }
        }

        return $unique;
    }
}
