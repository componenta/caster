<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Mime\MimeType;
use Componenta\Stdlib\BitRate;
use Componenta\Stdlib\Byte;
use Componenta\Stdlib\Duration;
use Componenta\Stdlib\Email;
use Componenta\Stdlib\IpAddress;
use Componenta\Stdlib\IpNetwork;
use Componenta\Stdlib\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValueCastTest extends TestCase
{
    /** @return iterable<string, array{string, mixed, class-string, int|float|string}> */
    public static function values(): iterable
    {
        yield 'email' => ['email', ' Alex@EXAMPLE.ORG ', Email::class, 'Alex@example.org'];
        yield 'default region' => ['phone', '916 123-45-67', Phone::class, '+79161234567'];
        yield 'explicit region' => ['phone:US', '(415) 555-2671', Phone::class, '+14155552671'];
        yield 'international number does not need a local region' => ['phone:ZZ', '+1 415 555 2671', Phone::class, '+14155552671'];
        yield 'international' => ['phone', '+1 415 555 2671', Phone::class, '+14155552671'];
        yield 'bytes' => ['byte', 0, Byte::class, 0];
        yield 'decimal' => ['byte', '1 MB', Byte::class, 1_000_000];
        yield 'binary' => ['byte', '1 MiB', Byte::class, 1_048_576];
        yield 'numeric text in bits' => ['byte:bits', '16', Byte::class, 2];
        yield 'bits' => ['byte:bits', 8, Byte::class, 1];
        yield 'fraction' => ['byte:bits', 1, Byte::class, 0.125];
        yield 'bps' => ['bit_rate', 6, BitRate::class, 6];
        yield 'megabits' => ['bit_rate', '1 Mbps', BitRate::class, 1_000_000];
        yield 'megabytes' => ['bit_rate', '1 MBps', BitRate::class, 8_000_000];
        yield 'IPv6' => ['ip_address', '2001:0db8::1', IpAddress::class, '2001:db8::1'];
        yield 'network' => ['ip_network', '192.0.2.9/24', IpNetwork::class, '192.0.2.0/24'];
        yield 'ISO duration' => ['duration', 'PT45S', Duration::class, 'PT45S'];
        yield 'seconds' => ['duration', 61, Duration::class, 'PT1M1S'];
        yield 'media type' => ['mime_type', 'APPLICATION/JSON', MimeType::class, 'application/json'];
    }

    /** @param class-string $type */
    #[DataProvider('values')]
    public function testValuesUseTheirNativeTypesAndPreserveInstances(string $operation, mixed $raw, string $type, int|float|string $expected): void
    {
        $provider = new CasterProvider();
        $caster = $provider->provide($operation);
        self::assertNotNull($caster);
        $object = $caster->cast($raw);
        self::assertInstanceOf($type, $object);
        $actual = match (true) {
            $object instanceof Byte, $object instanceof MimeType => $object->value,
            $object instanceof BitRate => $object->toBits(),
            $object instanceof \Stringable => (string) $object,
            default => self::fail('Unexpected value object'),
        };
        self::assertSame($expected, $actual);
        self::assertSame($object, $caster->cast($object));
        self::assertSame(['k' => $object, 'n' => null], $provider->provide('map:?' . $operation)?->cast(['k' => $object, 'n' => null]));
    }

    /** @return iterable<string, array{string, mixed, class-string<\Throwable>}> */
    public static function invalidValues(): iterable
    {
        yield 'email' => ['email', "alex@example.org\n", \InvalidArgumentException::class];
        yield 'unsupported region for a local number' => ['phone:ZZ', '4155552671', \InvalidArgumentException::class];
        yield 'phone' => ['phone:US', '123', \InvalidArgumentException::class];
        yield 'size' => ['byte', '1 Mbps', \InvalidArgumentException::class];
        yield 'nonfinite' => ['byte', INF, \InvalidArgumentException::class];
        yield 'rate' => ['bit_rate', -1, \InvalidArgumentException::class];
        yield 'rate unit' => ['bit_rate', '1 MiB', \ValueError::class];
        yield 'IP' => ['ip_address', '300.0.0.0', \InvalidArgumentException::class];
        yield 'network' => ['ip_network', '192.0.2.1/33', \InvalidArgumentException::class];
        yield 'duration' => ['duration', 'tomorrow', \InvalidArgumentException::class];
        yield 'media type' => ['mime_type', '*/*', \InvalidArgumentException::class];
    }

    /** @param class-string<\Throwable> $cause */
    #[DataProvider('invalidValues')]
    public function testInvalidItemReportsTheInputAndFactoryError(string $operation, mixed $raw, string $cause): void
    {
        $caster = (new CasterProvider())->provide('map:?' . $operation);
        self::assertNotNull($caster);
        try {
            $caster->cast([null, $raw]);
            self::fail('Invalid item was accepted');
        } catch (CasterException $e) {
            self::assertSame($raw, $e->value);
            self::assertInstanceOf($cause, $e->getPrevious());
        }
    }

    public function testPhoneUsesTheRegionInsideANestedDefinition(): void
    {
        $caster = (new CasterProvider())->provide('map:?phone:US');
        self::assertNotNull($caster);
        $phones = $caster->cast(['office' => '(415) 555-2671', 'home' => null]);
        self::assertIsArray($phones);
        self::assertInstanceOf(Phone::class, $phones['office']);
        self::assertSame('+14155552671', (string) $phones['office']);
        self::assertNull($phones['home']);
    }

    /** @return list<array{string}> */
    public static function invalidOptions(): array
    {
        return [['phone:'], ['phone:US,GB'], ['byte:bit'], ['email:lower'], ['snake:extra']];
    }

    #[DataProvider('invalidOptions')]
    public function testInvalidOptionsFailAtLookup(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide($name);
    }
}
