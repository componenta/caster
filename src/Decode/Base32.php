<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Caster\Internal;

final class Base32 implements CasterInterface
{
    public function cast(mixed $value): string
    {
        $text = StringInput::require($value);
        try {
            return Internal\Base32::decode($text);
        } catch (\InvalidArgumentException $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
