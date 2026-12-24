<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

final class Boolean implements CasterInterface
{
    public function cast(mixed $value): bool
    {
        if (is_bool($value) || is_int($value)) {
            return (bool) $value;
        }

        if (!is_string($value)) {
            throw new CasterException($value);
        }

        return match (strtolower(trim($value, " \t\r\n\v\f"))) {
            '1', 'true', 'yes', 'on' => true,
            '0', 'false', 'no', 'off', '' => false,
            default => throw new CasterException($value),
        };
    }
}
