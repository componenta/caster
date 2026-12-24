<?php

declare(strict_types=1);

namespace Componenta\Caster\Numeric;

use Componenta\Caster\CasterProvider;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerClass('abs', Abs::class);
        $registry->registerRaw('round', static fn(?string $precision) => new Round(
            $precision === null ? 0 : self::precision($precision),
        ));
        $registry->register('clamp', static function (array $bounds): Clamp {
            if (count($bounds) > 2) {
                throw new \InvalidArgumentException('Clamp accepts at most two bounds.');
            }

            return new Clamp(
                isset($bounds[0]) ? self::bound($bounds[0]) : 0.0,
                isset($bounds[1]) ? self::bound($bounds[1]) : PHP_FLOAT_MAX,
            );
        });
    }

    private static function precision(string $value): int
    {
        // PHP parses fractional and out-of-range numeric strings as floats.
        if (is_numeric($value) && is_int($precision = +$value)) {
            return $precision;
        }

        throw new \InvalidArgumentException('Round requires an integer precision.');
    }

    private static function bound(string $value): float
    {
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('Clamp requires numeric bounds.');
        }

        return (float) $value;
    }
}
