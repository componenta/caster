<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class Base64Url implements CasterInterface
{
    public function cast(mixed $value): string
    {
        $text = StringInput::require($value);
        $bytes = base64_decode(strtr($text, '-_', '+/'), true);
        return $bytes !== false ? $bytes : throw new CasterException($value);
    }
}
