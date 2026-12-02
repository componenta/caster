<?php

declare(strict_types=1);

namespace Componenta\Caster;

use InvalidArgumentException;

/**
 * Clamps a numeric value to a min/max range.
 *
 * Usage: "clamp:0,100" -> 150 -> 100, -5 -> 0
 */
final class Clamp implements CasterInterface
{
    private(set) string $name = 'clamp';

    public function __construct(
        private readonly float $min,
        private readonly float $max,
    ) {
        if (is_nan($this->min) || is_nan($this->max) || $this->min > $this->max) {
            throw new InvalidArgumentException('Clamp requires ordered numeric bounds.');
        }
    }

    public function cast(mixed $value): int|float
    {
        if (!is_numeric($value) || (is_float($value) && is_nan($value))) {
            throw new CasterException($value, $this->name);
        }

        $float = (float) $value;

        return max($this->min, min($this->max, $float));
    }
}
