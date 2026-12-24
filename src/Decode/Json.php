<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\JsonDecoder;

final class Json implements CasterInterface
{
    public function cast(mixed $value): mixed
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value)) {
            throw new CasterException($value);
        }

        return JsonDecoder::decode($value);
    }
}
