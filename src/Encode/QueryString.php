<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\QueryKey;

use function Componenta\Array\array_query;

final class QueryString implements CasterInterface
{
    public function cast(mixed $value): string
    {
        if (!is_array($value) || !self::representable($value, 0)) {
            throw new CasterException($value);
        }

        return array_query($value);
    }

    /** @param array<array-key, mixed> $fields */
    private static function representable(array $fields, int $depth): bool
    {
        if ($depth > QueryKey::MAX_DEPTH) {
            return false;
        }
        foreach ($fields as $key => $field) {
            if (!QueryKey::validSegment((string) $key, $depth !== 0)) {
                return false;
            }
            if (is_array($field)) {
                if ($field === [] || !self::representable($field, $depth + 1)) {
                    return false;
                }
            } elseif ($field !== null && !is_scalar($field)) {
                return false;
            }
        }

        return true;
    }
}
