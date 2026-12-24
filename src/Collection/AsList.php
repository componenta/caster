<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterInterface;
use function Componenta\Array\array_wrap;

final class AsList implements CasterInterface
{
    /** @return list<mixed> */
    public function cast(mixed $value): array
    {
        return array_values(array_wrap($value));
    }
}
