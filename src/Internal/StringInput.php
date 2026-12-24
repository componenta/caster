<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

use Componenta\Caster\CasterException;

/** @internal */
final class StringInput
{
    public static function require(mixed $value): string
    {
        if (!is_string($value)) {
            throw new CasterException($value);
        }

        return $value;
    }

    public static function utf8(mixed $value): string
    {
        $text = self::require($value);
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new CasterException($value, previous: new \InvalidArgumentException('Expected valid UTF-8.'));
        }

        return $text;
    }

    /**
     * Native decoders may emit a warning and otherwise return partial output.
     *
     * @template T
     * @param callable(string): T $decode
     * @return T
     */
    public static function decode(string $text, callable $decode): mixed
    {
        set_error_handler(static function (int $severity, string $message): never {
            throw new \ErrorException($message, severity: $severity);
        }, E_WARNING);
        try {
            return $decode($text);
        } catch (\ErrorException $error) {
            throw new CasterException($text, previous: $error);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @template T of object
     * @param callable(string): T $parse
     * @return T
     */
    public static function parse(mixed $value, callable $parse): object
    {
        $text = self::require($value);
        try {
            return $parse($text);
        } catch (\InvalidArgumentException $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
