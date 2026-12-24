<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class Base64 implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return base64_encode(StringInput::require($value));
    }
}
