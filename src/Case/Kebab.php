<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class Kebab extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return implode('-', CaseWords::words($value));
    }
}
