<?php

declare(strict_types=1);

namespace Componenta\Caster\Numeric;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use InvalidArgumentException;

/**
 * Clamps a numeric value to a min/max range.
 *
 * Usage: "clamp:0,100" -> 150 -> 100, -5 -> 0
 */
final class Clamp implements CasterInterface
{
    public function __construct(
        private readonly float $min,
        private readonly float $max,
    ) {
        if (!is_finite($this->min) || !is_finite($this->max) || $this->min > $this->max) {
            throw new InvalidArgumentException('Clamp requires finite, ordered bounds.');
        }
    }

    public function cast(mixed $value): float
    {
        if (!is_numeric($value) || (is_float($value) && is_nan($value))) {
            throw new CasterException($value);
        }

        $float = (float) $value;

        return max($this->min, min($this->max, $float));
    }
}
