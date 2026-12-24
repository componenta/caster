<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Upper extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_strtoupper($value, 'UTF-8');
    }
}
