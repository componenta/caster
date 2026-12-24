<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterInterface;

/**
 * Provides a fallback value for null or empty strings.
 *
 * Usage: "default:fallback" -> null -> "fallback", "" -> "fallback", "value" -> "value"
 */
final class DefaultValue implements CasterInterface
{
    public function __construct(
        private readonly string $default,
    ) {}

    public function cast(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $this->default;
        }

        return $value;
    }
}
