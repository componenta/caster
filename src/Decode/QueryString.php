<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\QueryKey;
use Componenta\Caster\Internal\StringInput;

final class QueryString implements CasterInterface
{
    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        $text = StringInput::require($value);
        // A literal NUL terminates parse_str input. Percent-encoded NUL in a value is safe.
        if (str_contains($text, "\0")) {
            throw new CasterException($value, previous: new \InvalidArgumentException('Raw NUL in query string.'));
        }

        // Count fields using the same separators as parse_str, including custom ones.
        $separators = (string) ini_get('arg_separator.input');
        if (!str_contains($separators, '&') && str_contains($text, '&')) {
            throw new CasterException($value, previous: new \InvalidArgumentException('PHP cannot split on ampersands.'));
        }
        $parts = $separators === '&'
            ? explode('&', $text)
            : preg_split('/[' . preg_quote($separators, '/') . ']/', $text);
        if ($parts === false) {
            throw new CasterException($value);
        }
        $fields = 0;
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $key = urldecode(explode('=', $part, 2)[0]);
            if (!QueryKey::validPath($key)) {
                throw new CasterException($value, previous: new \InvalidArgumentException('Ambiguous query key.'));
            }
            ++$fields;
        }

        $result = StringInput::decode($text, static function (string $query): array {
            parse_str($query, $fields);
            return $fields;
        });

        $leaves = 0;
        array_walk_recursive($result, static function () use (&$leaves): void {
            ++$leaves;
        });
        if ($leaves !== $fields) {
            throw new CasterException($value, previous: new \InvalidArgumentException('Overlapping query keys.'));
        }

        return $result;
    }
}
