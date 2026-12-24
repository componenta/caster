<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Stdlib\IpAddress as IpAddressValue;

final class IpAddress implements CasterInterface
{
    public function cast(mixed $value): IpAddressValue
    {
        if ($value instanceof IpAddressValue) {
            return $value;
        }

        return StringInput::parse($value, IpAddressValue::fromString(...));
    }
}
