<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class Html implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return htmlspecialchars_decode(StringInput::utf8($value), ENT_QUOTES | ENT_HTML5);
    }
}
