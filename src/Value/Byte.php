<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Number\Exception\NumberExceptionInterface;
use Componenta\Number\NumberParser;
use Componenta\Stdlib\Byte as ByteValue;

final class Byte implements CasterInterface
{
    public function __construct(private readonly bool $bits = false) {}

    public function cast(mixed $value): ByteValue
    {
        if ($value instanceof ByteValue) {
            return $value;
        }

        try {
            if (is_int($value) || is_float($value)) {
                return $this->bits ? ByteValue::fromBits($value) : new ByteValue($value);
            }
            if (is_string($value)) {
                return $this->bits
                    ? ByteValue::fromBits(NumberParser::parse($value))
                    : ByteValue::fromHumanReadable($value);
            }
        } catch (\InvalidArgumentException|NumberExceptionInterface $error) {
            throw new CasterException($value, previous: $error);
        }

        throw new CasterException($value);
    }
}
