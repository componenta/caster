<?php

declare(strict_types=1);

namespace Componenta\Caster\Case;

/** @internal */
final class CaseWords
{
    public static function capitalize(string $word): string
    {
        return mb_ucfirst($word, 'UTF-8');
    }

    /** @return list<string> */
    public static function words(string $value): array
    {
        // Keep combining marks with their base character, including the last letter of an acronym.
        $value = preg_replace(
            [
                '/([\p{Ll}\p{N}]\p{M}*+)(?=[\p{Lu}\p{Lt}])/u',
                '/([\p{Lu}\p{Lt}]\p{M}*+)(?=[\p{Lu}\p{Lt}]\p{M}*+\p{Ll})/u',
            ],
            '$1 ',
            $value,
        ) ?? throw new \RuntimeException(preg_last_error_msg());
        $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', $value, -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false) {
            throw new \RuntimeException('Word splitting failed.');
        }
        return array_map(static fn(string $word): string => mb_strtolower($word, 'UTF-8'), $words);
    }

    /** @return list<string> */
    public static function titleWords(string $value): array
    {
        return array_map(self::capitalize(...), self::words($value));
    }

    public static function swap(string $value): string
    {
        return preg_replace_callback('/[\p{Lu}\p{Lt}\p{Ll}]/u', static fn(array $match): string =>
            preg_match('/\p{Ll}/u', $match[0]) === 1
                ? mb_strtoupper($match[0], 'UTF-8')
                : mb_strtolower($match[0], 'UTF-8'), $value)
            ?? throw new \RuntimeException('Case conversion failed.');
    }
}
