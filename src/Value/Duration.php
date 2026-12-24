<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Stdlib\Duration as DurationValue;

final class Duration implements CasterInterface
{
    public function cast(mixed $value): DurationValue
    {
        if ($value instanceof DurationValue) {
            return $value;
        }

        try {
            return match (true) {
                is_int($value) => DurationValue::fromSeconds($value),
                is_string($value) => DurationValue::fromISO8601($value),
                default => throw new CasterException($value),
            };
        } catch (\InvalidArgumentException|\OverflowException $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
