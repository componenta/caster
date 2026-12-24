<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use BackedEnum;

final class EnumBackingValue implements CasterInterface
{
    public function cast(mixed $value): int|string
    {
        if (!$value instanceof BackedEnum) {
            throw new CasterException($value);
        }

        return $value->value;
    }
}
