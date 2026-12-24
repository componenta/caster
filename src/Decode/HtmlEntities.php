<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class HtmlEntities implements CasterInterface
{
    public function cast(mixed $value): string
    {
        return html_entity_decode(StringInput::utf8($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
