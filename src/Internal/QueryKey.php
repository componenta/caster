<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

/** @internal Names that survive PHP query parsing without being rewritten. */
final class QueryKey
{
    public const int MAX_DEPTH = 64;

    public static function validSegment(string $key, bool $nested): bool
    {
        if ($key === '' || strpbrk($key, "[]\0") !== false) {
            return false;
        }

        // parse_str treats a single whitespace byte in brackets as an empty index.
        return $nested
            ? strlen($key) !== 1 || !str_contains(" \t\r\n\v\f", $key)
            : preg_match('/[.\s]/', $key) === 0;
    }

    public static function validPath(string $path): bool
    {
        $parts = explode('[', $path, self::MAX_DEPTH + 2);
        if (count($parts) > self::MAX_DEPTH + 1 || !self::validSegment($parts[0], false)) {
            return false;
        }

        for ($i = 1, $count = count($parts); $i < $count; ++$i) {
            $part = $parts[$i];
            if ($part === ']') {
                continue; // An explicit [] appends a value.
            }
            if (!str_ends_with($part, ']') || !self::validSegment(substr($part, 0, -1), true)) {
                return false;
            }
        }

        return true;
    }
}
