<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

use Componenta\Caster\CasterException;
use JsonException;

/** @internal */
final class JsonDecoder
{
    /**
     * @throws CasterException
     */
    public static function decode(string $value): mixed
    {
        try {
            return json_decode($value, true, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
