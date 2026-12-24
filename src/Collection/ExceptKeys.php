<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use function Componenta\Array\array_except;

final class ExceptKeys implements CasterInterface
{
    /** @param list<string> $keys */
    public function __construct(private readonly array $keys)
    {
        if ($keys === [] || in_array('', $keys, true)) {
            throw new \InvalidArgumentException('Except requires non-empty key names.');
        }
    }

    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        return array_except($value, $this->keys);
    }
}
