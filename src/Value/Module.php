<?php

declare(strict_types=1);

namespace Componenta\Caster\Value;

use Componenta\Caster\CasterProvider;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerRaw('enum', static fn(?string $class) => new EnumValue(trim($class ?? '')));
        $registry->registerClass('enum_value', EnumBackingValue::class);
        $registry->registerClass('uuid', Uuid::class);
        $registry->registerClass('email', Email::class);
        $registry->registerClass('bit_rate', BitRate::class);
        $registry->registerClass('duration', Duration::class);
        $registry->registerClass('ip_address', IpAddress::class);
        $registry->registerClass('ip_network', IpNetwork::class);
        $registry->registerClass('mime_type', MimeType::class);

        $registry->register('phone', static fn(array $p) => match (count($p)) {
            0 => new Phone(),
            1 => new Phone($p[0]),
            default => throw new \InvalidArgumentException('Phone accepts one region.'),
        });
        $registry->register('byte', static fn(array $p) => match ($p) {
            [] => new Byte(),
            ['bits'] => new Byte(bits: true),
            default => throw new \InvalidArgumentException('Byte accepts only the "bits" mode.'),
        });
    }
}
