<?php

declare(strict_types=1);

namespace Componenta\Caster\Text;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/** Trim and replace each run of Unicode whitespace with one space. */
final class Squish implements CasterInterface
{
    public function cast(mixed $value): string
    {
        if (!is_string($value)) {
            throw new CasterException($value);
        }

        $text = preg_replace('/\s+/u', ' ', $value);
        if ($text === null) {
            throw new CasterException($value);
        }

        return trim($text, ' ');
    }
}
