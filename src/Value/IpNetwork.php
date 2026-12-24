<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Stdlib\IpNetwork as IpNetworkValue;

final class IpNetwork implements CasterInterface
{
    public function cast(mixed $value): IpNetworkValue
    {
        if ($value instanceof IpNetworkValue) {
            return $value;
        }

        return StringInput::parse($value, IpNetworkValue::fromString(...));
    }
}
