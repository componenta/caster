<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Caster\Internal;

final class Base64Url implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return Internal\Base64Url::encode(StringInput::require($value));
    }
}
