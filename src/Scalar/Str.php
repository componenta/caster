<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal;

final class Str implements CasterInterface
{
    public function cast(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if ($value === null) {
            throw new CasterException($value);
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return Internal\StringValue::from($value);
    }
}
