<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class QuotedPrintable implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return quoted_printable_encode(StringInput::require($value));
    }
}
