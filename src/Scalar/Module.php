<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterProvider;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerClass('int', Integer::class);
        $registry->registerClass('bool', Boolean::class);
        $registry->registerClass('float', Decimal::class);
        $registry->registerClass('string', Str::class);
        $registry->registerClass('array', Arr::class);
        $registry->registerClass('nullable', Nullable::class);
        $registry->registerRaw('default', static fn(?string $text) => new DefaultValue($text ?? ''));
    }
}
