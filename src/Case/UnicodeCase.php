<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

/** @internal */
abstract class UnicodeCase implements CasterInterface
{
    final public function cast(mixed $value): string
    {
        $text = StringInput::utf8($value);
        try {
            return $this->convert($text);
        } catch (\RuntimeException $error) {
            throw new CasterException($value, previous: $error);
        }
    }

    abstract protected function convert(string $value): string;
}
