<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Identity\Uuid as UuidValue;

final class Uuid implements CasterInterface
{
    public function cast(mixed $value): UuidValue
    {
        if ($value instanceof UuidValue) {
            return $value;
        }

        return StringInput::parse($value, UuidValue::fromString(...));
    }
}
