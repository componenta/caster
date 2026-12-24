<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class FormUrl implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return urlencode(StringInput::require($value));
    }
}
