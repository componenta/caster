<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class Base64 implements CasterInterface
{
    public function cast(mixed $value): string
    {
        $decoded = base64_decode(StringInput::require($value), true);
        if ($decoded === false) {
            throw new CasterException($value);
        }

        return $decoded;
    }
}
