<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

use Componenta\Caster\CasterException;
use Stringable;
use Throwable;

/** @internal String conversion with the same representation as PHP array functions. */
final class StringValue
{
    public static function from(mixed $value): string
    {
        if ($value === null || is_scalar($value)) {
            return (string) $value;
        }
        if (!$value instanceof Stringable) {
            throw new CasterException($value);
        }

        try {
            return (string) $value;
        } catch (Throwable $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
