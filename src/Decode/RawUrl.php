<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class RawUrl implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return rawurldecode(StringInput::require($value));
    }
}
