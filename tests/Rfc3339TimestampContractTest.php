<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Clock\DateTimeFactory;
use Componenta\Clock\DateTimeFactoryInterface;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Rfc3339TimestampContractTest extends TestCase
{
    #[DataProvider('timestampValues')]
    public function testRendersUnixTimestampInUtc(int|string $input, string $expected): void
    {
        $caster = (new CasterProvider(new DateTimeFactory('Europe/Stockholm')))->provide('date:rfc3339');
        self::assertNotNull($caster);

        self::assertSame($expected, $caster->cast($input));
    }

    /** @return iterable<string, array{int|string, string}> */
    public static function timestampValues(): iterable
    {
        yield 'last four-digit UTC year' => ['253402300799', '9999-12-31T23:59:59+00:00'];
        yield 'first four-digit UTC year' => ['-62167219200', '0000-01-01T00:00:00+00:00'];
        yield '2040' => ['2208988800', '2040-01-01T00:00:00+00:00'];
        yield '1900' => ['-2208988800', '1900-01-01T00:00:00+00:00'];
        yield 'first second above the signed 32-bit range' => ['2147483648', '2038-01-19T03:14:08+00:00'];
        yield 'first second below the signed 32-bit range' => ['-2147483649', '1901-12-13T20:45:51+00:00'];
        yield 'wide negative fraction' => ['-2147483649.9', '1901-12-13T20:45:51+00:00'];
        yield 'wide positive exponent' => ['+2.2089888005e9', '2040-01-01T00:00:00+00:00'];
        yield 'positive padded timestamp' => ["\f+00000000002208988800\t", '2040-01-01T00:00:00+00:00'];
        yield 'negative padded timestamp' => ["\t-00000000002208988800\r\n", '1900-01-01T00:00:00+00:00'];
        yield 'signed 32-bit maximum' => [' +0002147483647 ', '2038-01-19T03:14:07+00:00'];
        yield 'signed 32-bit minimum' => [' -0002147483648 ', '1901-12-13T20:45:52+00:00'];
        yield 'native integer' => [12, '1970-01-01T00:00:12+00:00'];
        yield 'positive fraction truncates toward zero' => ['12.9', '1970-01-01T00:00:12+00:00'];
        yield 'negative fraction truncates toward zero' => ['-12.9', '1969-12-31T23:59:48+00:00'];
        yield 'positive scientific string truncates toward zero' => ['+1.25e1', '1970-01-01T00:00:12+00:00'];
        yield 'negative scientific string truncates toward zero' => ['-1.25e1', '1969-12-31T23:59:48+00:00'];
    }

    /** @return iterable<string, array{int|string|DateTimeImmutable}> */
    public static function outOfRange(): iterable
    {
        yield 'numeric overflow is not the epoch' => ['1e999'];
        yield 'five-digit year' => ['253402300800'];
        yield 'negative year' => ['-62167219201'];
        yield 'timezone conversion crosses into year 10000' => [new DateTimeImmutable('9999-12-31 23:00:00-01:00')];
        if (PHP_INT_SIZE === 8) {
            yield 'native maximum' => [PHP_INT_MAX];
        }
    }

    #[DataProvider('outOfRange')]
    public function testRejectsInstantsWithoutAFourDigitUtcYear(mixed $input): void
    {
        try {
            (new CasterProvider())->provide('date:rfc3339')?->cast($input);
            self::fail('Expected an invalid RFC 3339 instant');
        } catch (CasterException $error) {
            self::assertSame($input, $error->value);
        }
    }

    public function testUsesTheInjectedFactoryForNativeAndWideTimestamps(): void
    {
        $date = new DateTimeImmutable('2026-07-01T12:30:00+03:00');
        $factory = $this->createStub(DateTimeFactoryInterface::class);
        $factory->method('fromTimestamp')->willReturn($date);
        $factory->method('fromFormat')->willReturn($date);
        $caster = (new CasterProvider($factory))->provide('date:rfc3339');
        self::assertNotNull($caster);

        self::assertSame('2026-07-01T09:30:00+00:00', $caster->cast(0));
        self::assertSame('2026-07-01T09:30:00+00:00', $caster->cast('2208988800'));
    }

    public function testNullStillRequiresAnExplicitNullableDirective(): void
    {
        $this->expectException(CasterException::class);

        (new CasterProvider())->provide('date:rfc3339')?->cast(null);
    }
}
