<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Number\Exception\NumberExceptionInterface;
use Componenta\Number\NumberParser;

final class Integer implements CasterInterface
{
    public function cast(mixed $value): int
    {
        if (!is_scalar($value)) {
            throw new CasterException($value);
        }

        if (is_float($value)) {
            // Truncate first. A native cast warns or wraps if the integer cannot be represented.
            try {
                return NumberParser::parseInt($value < 0 ? ceil($value) : floor($value));
            } catch (NumberExceptionInterface $error) {
                throw new CasterException($value, previous: $error);
            }
        }

        return (int) $value;
    }
}
