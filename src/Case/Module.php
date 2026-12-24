<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

use Componenta\Caster\CasterProvider;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerClass('camel', Camel::class);
        $registry->registerClass('dot', Dot::class);
        $registry->registerClass('kebab', Kebab::class);
        $registry->registerClass('lower', Lower::class);
        $registry->registerClass('lower_first', LowerFirst::class);
        $registry->registerClass('pascal', Pascal::class);
        $registry->registerClass('screaming_snake', ScreamingSnake::class);
        $registry->registerClass('sentence', Sentence::class);
        $registry->registerClass('snake', Snake::class);
        $registry->registerClass('swap', Swap::class);
        $registry->registerClass('title', Title::class);
        $registry->registerClass('train', Train::class);
        $registry->registerClass('upper', Upper::class);
        $registry->registerClass('upper_first', UpperFirst::class);
    }
}
