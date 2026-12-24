<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Stdlib\Email as EmailValue;

final class Email implements CasterInterface
{
    public function cast(mixed $value): EmailValue
    {
        if ($value instanceof EmailValue) {
            return $value;
        }

        return StringInput::parse($value, EmailValue::fromString(...));
    }
}
