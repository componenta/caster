<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Temporal\DateTime as DateTimeCaster;
use Componenta\Clock\DateTimeFactory;
use Componenta\Clock\DateTimeFactoryInterface;
use Componenta\Clock\Exception\DateTimeParseException;
use DateTime;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClockCompatibilityTest extends TestCase
{
    /** @return iterable<string, array{string, int|string|DateTime}> */
    public static function rejectedDateInputs(): iterable
    {
        yield 'datetime rejected date object' => ['datetime', new DateTime('@0')];
        foreach (['datetime', 'date', 'date:rfc3339'] as $name) {
            yield "$name empty" => [$name, ''];
            yield "$name whitespace" => [$name, " \t "];
            yield "$name rejected timestamp" => [$name, 0];
        }
    }

    #[DataProvider('rejectedDateInputs')]
    public function testInvalidInputCannotBecomeTheCurrentTimeOrLeakAClockFailure(string $name, int|string|DateTime $input): void
    {
        $cause = new DateTimeParseException('outside the supported range');
        $factory = $this->createStub(DateTimeFactoryInterface::class);
        $factory->method('fromTimestamp')->willThrowException($cause);
        $factory->method('fromInterface')->willThrowException($cause);
        $caster = (new CasterProvider($factory))->provide($name);
        self::assertNotNull($caster);

        try {
            $caster->cast($input);
            self::fail('Expected a rejected date');
        } catch (CasterException $error) {
            self::assertSame($input, $error->value);
            if (!is_string($input)) {
                self::assertSame($cause, $error->getPrevious());
            }
        }
    }

    public function testDateParsesTextOnceAndBypassesClockForDateObjects(): void
    {
        $factory = $this->createMock(DateTimeFactoryInterface::class);
        $factory->expects(self::never())->method('fromInterface');
        $instant = new DateTimeImmutable('2026-01-01T00:30:00+02:00');
        $factory->expects(self::once())->method('parse')->with('custom input')->willReturn($instant);

        $date = (new CasterProvider($factory))->provide('date:iso8601');
        self::assertNotNull($date);
        self::assertSame('2026-01-01T00:30:00+02:00', $date->cast('custom input'));
        self::assertSame('2026-01-01T00:30:00+02:00', $date->cast($instant));
    }

    public function testDateTimeCasterPreservesInstantsAndUsesConfiguredTimezone(): void
    {
        $caster = new DateTimeCaster(factory: new DateTimeFactory('Europe/Stockholm'));
        self::assertSame('1970-01-01 01:00:00+01:00', $caster->cast(0)->format('Y-m-d H:i:sP'));
        $input = new DateTime('2026-07-01T12:30:00.123456+03:00');
        $actual = $caster->cast($input);
        self::assertInstanceOf(DateTimeImmutable::class, $actual);
        self::assertSame('2026-07-01 11:30:00.123456+02:00', $actual->format('Y-m-d H:i:s.uP'));
        self::assertSame($input->format('U.u'), $actual->format('U.u'));
        self::assertSame($actual->format('U.u'), $caster->cast('2026-07-01T12:30:00.123456+03:00')->format('U.u'));
        self::assertSame('2026-07-01 12:30:00.123456+03:00', $input->format('Y-m-d H:i:s.uP'));
    }

    public function testConfiguredZoneAppliesToParsingAndTimestampsButNotToUtcOutput(): void
    {
        $p = new CasterProvider(new DateTimeFactory('Europe/Stockholm'));
        self::assertSame('2025-12-31 23:00', $p->provide('date:Y-m-d H:i')?->cast('2026-01-01 00:00+02:00'));
        self::assertSame(-3600, $p->provide('timestamp')?->cast('1970-01-01 00:00:00'));
        self::assertSame('1970-01-01 01:00', $p->provide('date:Y-m-d H:i')?->cast(0));
        self::assertSame('1969-12-31T23:00:00+00:00', $p->provide('date:rfc3339')?->cast('01.01.1970'));
    }

    public function testClockDeterminesTheResultAtDaylightSavingTransitions(): void
    {
        $factory = new DateTimeFactory('Europe/Stockholm');
        $p = new CasterProvider($factory);
        $format = $p->provide('datetime:Y-m-d H:i');
        self::assertNotNull($format);
        foreach (['2026-03-29 02:30', '2026-10-25 02:30'] as $input) {
            self::assertEquals($factory->fromFormat('!Y-m-d H:i', $input), $format->cast($input));
        }
        self::assertSame('2026-10-25T00:30:00+00:00', $p->provide('date:rfc3339')?->cast('2026-10-25T02:30:00+02:00'));
    }

    public function testFactoryOwnsAutomaticAndFormattedParsingIncludingDateLists(): void
    {
        $factory = $this->createMock(DateTimeFactoryInterface::class);
        $instant = new DateTimeImmutable('2024-02-29T00:00:00Z');
        $factory->expects(self::once())->method('parse')->with('tomorrow')->willReturn($instant);
        $factory->expects(self::exactly(2))->method('fromFormat')->with('!d.m.Y', '1.2.2026')->willReturn($instant);
        $p = new CasterProvider($factory);
        self::assertSame($instant, $p->provide('datetime')?->cast('tomorrow'));
        self::assertSame($instant, $p->provide('datetime:d.m.Y')?->cast('1.2.2026'));
        self::assertSame(['dates' => ['2024-02-29']], $p->provide('dates')?->cast('1.2.2026'));
    }

    public function testClockRejectionPreservesTheCauseAndOriginalString(): void
    {
        $factory = $this->createStub(DateTimeFactoryInterface::class);
        $cause = new DateTimeParseException('outside the supported range');
        $factory->method('parse')->willThrowException($cause);
        $factory->method('fromFormat')->willThrowException($cause);
        $provider = new CasterProvider($factory);
        foreach (['datetime', 'datetime:d.m.Y', 'date:d.m.Y'] as $name) {
            $caster = $provider->provide($name);
            self::assertNotNull($caster);
            try {
                $caster->cast('1.2.2026');
                self::fail('Expected a conversion error');
            } catch (CasterException $error) {
                self::assertSame('1.2.2026', $error->value);
                self::assertSame($cause, $error->getPrevious());
            }
        }
    }

    public function testRfc3339PreservesUtcOutput(): void
    {
        $p = new CasterProvider(new DateTimeFactory('Europe/Stockholm'));
        $caster = $p->provide('date:rfc3339');
        self::assertNotNull($caster);
        self::assertSame('1970-01-01T00:00:00+00:00', $caster->cast(0));
        self::assertSame('1970-01-01T00:00:00+00:00', $caster->cast('0'));
        self::assertSame('2026-07-01T09:30:00+00:00', $caster->cast('2026-07-01T12:30:00+03:00'));
        self::assertSame('2026-07-01T09:30:00+00:00', $caster->cast(new DateTimeImmutable('2026-07-01T12:30:00+03:00')));
    }

    public function testParsingFailureKeepsTypedCasterExceptionAndClockCause(): void
    {
        foreach ([new DateTimeCaster(), new DateTimeCaster('d.m.Y')] as $caster) {
            try {
                $caster->cast('not-a-date');
                self::fail('Invalid date was accepted.');
            } catch (CasterException $exception) {
                self::assertInstanceOf(DateTimeParseException::class, $exception->getPrevious());
            }
        }
    }
}
