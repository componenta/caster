<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\DateTime as DateTimeCaster;
use Componenta\Caster\RFC3339;
use Componenta\Clock\DateTimeFactory;
use Componenta\Clock\Exception\DateTimeParseException;
use DateTime;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ClockCompatibilityTest extends TestCase
{
    public function testDateTimeCasterPreservesInstantsAndUsesConfiguredTimezone(): void
    {
        $caster = new DateTimeCaster(new DateTimeFactory('Europe/Stockholm'));
        self::assertSame('1970-01-01 01:00:00+01:00', $caster->cast(0)->format('Y-m-d H:i:sP'));
        $input = new DateTime('2026-07-01T12:30:00.123456+03:00');
        $actual = $caster->cast($input);
        self::assertInstanceOf(DateTimeImmutable::class, $actual);
        self::assertSame('2026-07-01 11:30:00.123456+02:00', $actual->format('Y-m-d H:i:s.uP'));
        self::assertSame($input->format('U.u'), $actual->format('U.u'));
        self::assertSame($actual->format('U.u'), $caster->cast('2026-07-01T12:30:00.123456+03:00')->format('U.u'));
        self::assertSame('2026-07-01 12:30:00.123456+03:00', $input->format('Y-m-d H:i:s.uP'));
    }

    public function testRfc3339CasterPreservesUtcOutput(): void
    {
        $caster = new RFC3339(new DateTimeFactory('Europe/Stockholm'));
        self::assertSame('1970-01-01T00:00:00+00:00', $caster->cast(0));
        self::assertSame('1970-01-01T00:00:00+00:00', $caster->cast('0'));
        self::assertSame('2026-07-01T09:30:00+00:00', $caster->cast('2026-07-01T12:30:00+03:00'));
        self::assertSame('2026-07-01T09:30:00+00:00', $caster->cast(new DateTimeImmutable('2026-07-01T12:30:00+03:00')));
    }

    public function testParsingFailureKeepsTypedCasterExceptionAndClockCause(): void
    {
        foreach ([new DateTimeCaster(), new RFC3339()] as $caster) {
            try {
                $caster->cast('not-a-date');
                self::fail('Invalid date was accepted.');
            } catch (CasterException $exception) {
                self::assertInstanceOf(DateTimeParseException::class, $exception->getPrevious());
            }
        }
    }
}
