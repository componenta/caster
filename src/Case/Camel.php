<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Camel extends UnicodeCase
{
    protected function convert(string $value): string
    {
        $words = CaseWords::words($value);
        $first = array_shift($words) ?? '';

        return $first . implode('', array_map(CaseWords::capitalize(...), $words));
    }
}
