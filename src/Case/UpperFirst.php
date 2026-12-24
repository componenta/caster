<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class UpperFirst extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_ucfirst($value, 'UTF-8');
    }
}
