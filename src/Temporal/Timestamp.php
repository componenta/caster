<?php

declare(strict_types=1);

namespace Componenta\Caster\Temporal;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

final class Timestamp implements CasterInterface
{
    public function __construct(private readonly DateTime $parser = new DateTime()) {}

    public function cast(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        try {
            return $this->parser->cast($value)->getTimestamp();
        } catch (\DateRangeError $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
