<?php

declare(strict_types=1);

namespace Componenta\Caster;

/**
 * Chains multiple casters sequentially.
 *
 * Each caster receives the output of the previous one:
 * "int|bool" on "1" -> Integer("1") -> 1 -> Boolean(1) -> true
 */
final readonly class Pipeline implements CasterInterface
{
    /** @param CasterInterface[] $casters */
    public function __construct(
        private array $casters,
    ) {}

    public function cast(mixed $value): mixed
    {
        foreach ($this->casters as $caster) {
            $value = $caster->cast($value);
        }

        return $value;
    }
}
