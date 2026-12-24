<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Pascal extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return implode('', CaseWords::titleWords($value));
    }
}
