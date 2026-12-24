<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Sentence extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_ucfirst(mb_strtolower($value, 'UTF-8'), 'UTF-8');
    }
}
