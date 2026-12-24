<?php

declare(strict_types=1);

namespace Componenta\Caster\Collection;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use function Componenta\Array\array_pluck;

final class Pluck implements CasterInterface
{
    public function __construct(private readonly string $field)
    {
        if ($field === '') {
            throw new \InvalidArgumentException('Pluck requires one field name.');
        }
    }

    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        try {
            return array_pluck($value, $this->field);
        } catch (\Throwable $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
