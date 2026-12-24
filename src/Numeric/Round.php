<?php

declare(strict_types=1);

namespace Componenta\Caster\Numeric;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Number\Exception\NumberOverflowException;
use Componenta\Number\IntegerMath;

/**
 * Rounds a numeric value to the specified precision.
 *
 * Usage: "round" (0 decimals) or "round:2"
 *
 * 3.14159 -> 3.14
 */
final readonly class Round implements CasterInterface
{
    public function __construct(
        private int $precision = 0,
    ) {}

    public function cast(mixed $value): int|float
    {
        if (!is_numeric($value)) {
            throw new CasterException($value);
        }

        $number = +$value;
        // Up to 10^9, decimal rounding stays exact and in range even on 32-bit PHP.
        if (is_float($number) || abs($number) <= 1_000_000_000) {
            return round($number, $this->precision);
        }

        // Round before converting to float. Adjacent integers can share a float.
        try {
            $rounded = IntegerMath::round($number, $this->precision);
        } catch (NumberOverflowException $error) {
            throw new CasterException($value, previous: $error);
        }

        $float = (float) $rounded;
        return $float >= -(float) PHP_INT_MIN || (int) $float !== $rounded ? $rounded : $float;
    }
}
