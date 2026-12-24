<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

final class Decimal implements CasterInterface
{
    public function cast(mixed $value): float
    {
        if (!is_scalar($value)) {
            throw new CasterException($value);
        }

        return (float) $value;
    }
}
