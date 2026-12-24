<?php

declare(strict_types=1);

namespace Componenta\Caster;

interface CasterExceptionInterface extends \Throwable
{
    /** The rejected input or collection item. */
    public mixed $value { get; }
}
