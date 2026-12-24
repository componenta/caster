<?php

declare(strict_types=1);

namespace Componenta\Caster\Temporal;

use Componenta\Caster\CasterProvider;
use Componenta\Clock\DateTimeFactoryInterface;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry, DateTimeFactoryInterface $factory): void
    {
        $parser = new DateTime(factory: $factory);

        // A date format may contain literal spaces, commas and colons.
        $registry->registerRaw('datetime', static fn(?string $format) => $format === null
            ? $parser
            : new DateTime($format, $factory));
        $registry->registerRaw('date', static fn(?string $format) => new Date($format ?? 'Y-m-d', $parser));
        $registry->registerRaw('timestamp', static function (?string $arguments) use ($parser): Timestamp {
            if ($arguments !== null) {
                throw new \InvalidArgumentException('Caster timestamp does not accept arguments.');
            }

            return new Timestamp($parser);
        });
        $registry->registerRaw('dates', static fn(?string $format) => new Dates(
            $format ?? 'd.m.Y',
            $factory,
        ));
    }
}
