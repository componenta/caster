<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Mime\MimeType as MimeTypeValue;

final class MimeType implements CasterInterface
{
    public function cast(mixed $value): MimeTypeValue
    {
        if ($value instanceof MimeTypeValue) {
            return $value;
        }

        return StringInput::parse($value, static fn(string $text) => new MimeTypeValue($text));
    }
}
