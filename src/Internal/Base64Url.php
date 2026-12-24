<?php

declare(strict_types=1);

namespace Componenta\Caster\Internal;

/** @internal */
final class Base64Url
{
    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
