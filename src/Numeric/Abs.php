<?php

declare(strict_types=1);

namespace Componenta\Caster\Numeric;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Returns the absolute value of a number.
 *
 * Use `?abs` for nullable inputs.
 */
final class Abs implements CasterInterface
{
    public function cast(mixed $value): int|float
    {
        if (!is_numeric($value)) {
            throw new CasterException($value);
        }

        return abs(+$value);
    }
}
