<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;
use Componenta\Stdlib\Phone as PhoneValue;

final class Phone implements CasterInterface
{
    public function __construct(private readonly string $region = 'RU')
    {
        if ($region === '') {
            throw new \InvalidArgumentException('Expected a phone region.');
        }
    }

    public function cast(mixed $value): PhoneValue
    {
        if ($value instanceof PhoneValue) {
            return $value;
        }

        return StringInput::parse($value, fn(string $text) => PhoneValue::create($text, $this->region));
    }
}
