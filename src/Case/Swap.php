<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Swap extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return CaseWords::swap($value);
    }
}
