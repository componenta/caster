<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterProvider;
use Componenta\Caster\CasterProviderInterface;
use Componenta\Caster\Internal\Definition;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerClass('list', AsList::class);
        $registry->registerClass('values', Values::class);
        $registry->registerClass('without_null', WithoutNull::class);
        $registry->registerClass('without_empty', WithoutEmpty::class);
        $registry->registerClass('csv', Csv::class);
        $registry->registerClass('csv_int', CsvInt::class);
        $registry->registerRaw('csv_contains', static fn(?string $needle) => new CsvContains($needle ?? ''));
        $registry->registerRaw('explode', static fn(?string $separator) => new Explode($separator ?? ','));
        $registry->registerRaw('implode', static fn(?string $separator) => new Implode($separator ?? ','));
        $registry->registerClass('unique', Unique::class);
        $registry->register('keys', static fn(array $p) => new Keys($p));
        $registry->register('except', static fn(array $p) => new ExceptKeys($p));
        $registry->register('pluck', static fn(array $p) => new Pluck(count($p) === 1 ? $p[0] : ''));

        // Commas belong to the item caster, e.g. map:clamp:10,20.
        $registry->registerRaw('map', static function (?string $arguments, CasterProviderInterface $provider): ?Map {
            $itemCaster = $provider->provide($arguments === null ? 'string' : Definition::nested($arguments));

            return $itemCaster !== null ? new Map($itemCaster) : null;
        });
    }
}
