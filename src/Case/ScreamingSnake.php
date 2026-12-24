<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

final class ScreamingSnake extends UnicodeCase
{
    protected function convert(string $value): string
    {
        return mb_strtoupper(implode('_', CaseWords::words($value)), 'UTF-8');
    }
}
