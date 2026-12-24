<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

/** @internal Whitespace around a pipeline step or map item belongs to the name only. */
final class Definition
{
    public static function nested(string $definition): string
    {
        // After the colon, preserve the complete argument for registerRaw().
        return str_contains($definition, ':')
            ? ltrim($definition, " \t\r\n\v\f")
            : trim($definition, " \t\r\n\v\f");
    }
}
