<?php

declare(strict_types=1);

namespace Componenta\Caster;

interface CasterInterface
{
    /** @throws CasterExceptionInterface When the value cannot be converted. */
    public function cast(mixed $value): mixed;
}
