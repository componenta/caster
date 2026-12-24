<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;

final class Json implements CasterInterface
{
    /**
     * @throws CasterException
     */
    public function cast(mixed $value): string
    {
        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION,
            );
        } catch (\Throwable $error) {
            throw new CasterException($value, previous: $error);
        }
    }
}
