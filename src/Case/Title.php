<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Title extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }
}
