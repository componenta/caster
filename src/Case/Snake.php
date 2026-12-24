<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Snake extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return implode('_', CaseWords::words($value));
    }
}
