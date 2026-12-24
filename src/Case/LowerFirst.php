<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class LowerFirst extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_lcfirst($value, 'UTF-8');
    }
}
