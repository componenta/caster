<?php

declare(strict_types=1);

namespace Componenta\Caster\Scalar;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal;

use function Componenta\Array\to_array;

/**
 * Casts values to array.
 *
 * Supported input types:
 * - array: returned as-is
 * - string: JSON-decoded
 * - object: Arrayable, iterator or public properties
 */
final class Arr implements CasterInterface
{
    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            return (array) Internal\JsonDecoder::decode($value);
        }

        if (is_object($value)) {
            try {
                return to_array($value);
            } catch (\Throwable $error) {
                throw new CasterException($value, previous: $error);
            }
        }

        throw new CasterException($value);
    }
}
