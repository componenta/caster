<?php

declare(strict_types=1);

namespace Componenta\Caster\Text;

use Componenta\Caster\CasterProvider;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerClass('trim', Trim::class);
        $registry->registerClass('squish', Squish::class);
        $registry->registerClass('digits', Digits::class);
        $registry->registerClass('strip_tags', StripTags::class);
        // Several native algorithm names contain a comma, e.g. tiger128,3.
        $registry->registerRaw('hash', static fn(?string $algorithm) => $algorithm === null
            ? new Hash()
            : new Hash(trim($algorithm)));
    }
}
