<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

/**
 * Casts a value to a backed enum case.
 *
 * Usage: "enum:App\Status" -> Status::from($value)
 *
 * "published" -> Status::Published
 */
final class EnumValue implements CasterInterface
{
    /** @var class-string<\BackedEnum> */
    private readonly string $enumClass;

    public function __construct(string $enumClass)
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, \BackedEnum::class)) {
            throw new \InvalidArgumentException('Expected a backed enum class.');
        }

        $this->enumClass = $enumClass;
    }

    public function cast(mixed $value): \BackedEnum
    {
        if ($value instanceof $this->enumClass) {
            return $value;
        }

        if (!is_int($value) && !is_string($value)) {
            throw new CasterException($value);
        }

        try {
            return $this->enumClass::from($value);
        } catch (\ValueError|\TypeError $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
