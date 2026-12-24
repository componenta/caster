<?php

declare(strict_types=1);

namespace Componenta\Caster\Text;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/** Extract ASCII digits as text, keeping leading zeros. */
final class Digits implements CasterInterface
{
    public function cast(mixed $value): string
    {
        if (!is_string($value)) {
            throw new CasterException($value);
        }

        return preg_replace('/[^0-9]+/', '', $value) ?? throw new CasterException($value);
    }
}
