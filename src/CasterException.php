<?php

declare(strict_types=1);

namespace Componenta\Caster;

final class CasterException extends \Exception implements CasterExceptionInterface
{
    public function __construct(
        public readonly mixed $value,
        ?string $message = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            $message ?? sprintf('Cannot cast a value of type "%s".', get_debug_type($value)),
            $code,
            $previous,
        );
    }
}
