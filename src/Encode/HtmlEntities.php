<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class HtmlEntities implements CasterInterface
{
    public function cast(mixed $value): string
    {
        $text = StringInput::utf8($value);

        return htmlentities($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
