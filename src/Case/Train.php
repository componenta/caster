<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Train extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return implode('-', CaseWords::titleWords($value));
    }
}
