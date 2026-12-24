<?php

declare(strict_types=1);

namespace Componenta\Caster\Text;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Stdlib\Hash as HashValue;

final readonly class Hash implements CasterInterface
{
    public string $algorithm;

    public function __construct(string $algorithm = 'md5')
    {
        $this->algorithm = strtolower($algorithm);
        if (!in_array($this->algorithm, hash_algos(), true)) {
            throw new \InvalidArgumentException(sprintf('Unknown hash algorithm: "%s"', $algorithm));
        }
    }

    public function cast(mixed $value): HashValue
    {
        if (!is_string($value)) {
            throw new CasterException($value);
        }

        return HashValue::compute($value, $this->algorithm);
    }
}
