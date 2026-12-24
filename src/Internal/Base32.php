<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

/** @internal Encode uppercase with padding. Decode either case with optional padding. */
final class Base32
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function encode(string $bytes): string
    {
        $buffer = $bits = 0;
        $output = '';
        for ($i = 0, $length = strlen($bytes); $i < $length; ++$i) {
            $buffer = ($buffer << 8) | ord($bytes[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $output .= self::ALPHABET[($buffer >> $bits) & 31];
            }
            $buffer &= (1 << $bits) - 1;
        }
        if ($bits > 0) {
            $output .= self::ALPHABET[$buffer << (5 - $bits)];
        }

        return $output . str_repeat('=', (8 - strlen($output) % 8) % 8);
    }

    public static function decode(string $text): string
    {
        $length = strlen($text);
        $body = strtoupper(rtrim($text, '='));
        $size = strlen($body);
        // A partial block must contain a whole number of bytes.
        $tail = $size % 8;
        $padding = $length - $size;
        if (!in_array($tail, [0, 2, 4, 5, 7], true) || ($padding !== 0 && $padding !== (8 - $tail) % 8)) {
            throw new \InvalidArgumentException('Invalid Base32 padding.');
        }

        $buffer = $bits = 0;
        $output = '';
        for ($i = 0; $i < $size; ++$i) {
            $index = strpos(self::ALPHABET, $body[$i]);
            if ($index === false) {
                throw new \InvalidArgumentException('Invalid Base32 digit.');
            }
            $buffer = ($buffer << 5) | $index;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 255);
                $buffer &= (1 << $bits) - 1;
            }
        }

        return $output;
    }
}
