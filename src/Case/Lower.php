<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Lower extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_strtolower($value, 'UTF-8');
    }
}
