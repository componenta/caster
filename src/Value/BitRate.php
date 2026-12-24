<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Stdlib\BitRate as BitRateValue;
use Componenta\Stdlib\BitRateUnit;

final class BitRate implements CasterInterface
{
    public function cast(mixed $value): BitRateValue
    {
        if ($value instanceof BitRateValue) {
            return $value;
        }

        try {
            return match (true) {
                is_int($value), is_float($value) => BitRateValue::bps($value, BitRateUnit::MBPS),
                is_string($value) => BitRateValue::fromHumanReadable($value),
                default => throw new CasterException($value),
            };
        } catch (\InvalidArgumentException|\ValueError $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
