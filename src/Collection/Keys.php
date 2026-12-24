<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Filters an array to only include whitelisted keys.
 *
 * Usage: "keys:name,email" -> ['name' => 'a', 'age' => 5] -> ['name' => 'a']
 */
final class Keys implements CasterInterface
{
    /** @param list<string> $allowedKeys */
    public function __construct(
        private readonly array $allowedKeys,
    ) {}

    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        return array_intersect_key($value, array_flip($this->allowedKeys));
    }
}
