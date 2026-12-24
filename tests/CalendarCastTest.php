<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Temporal\Date;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalendarCastTest extends TestCase
{
    public function testTimestampUsesUnixSecondsAcrossOffsetsAndBeforeTheEpoch(): void
    {
        $provider = new CasterProvider();
        $caster = $provider->provide('timestamp');
        self::assertNotNull($caster);
        self::assertSame(1767225600, $caster->cast('2026-01-01T02:00:00+02:00'));
        self::assertSame(-1, $caster->cast(new DateTimeImmutable('1969-12-31T23:59:59Z')));
        self::assertSame(0, $caster->cast(0));
        self::assertSame(PHP_INT_MAX, $caster->cast((string) PHP_INT_MAX));
        self::assertSame(0, $provider->provide('timestamp')?->cast('01.01.1970'));
    }

    public function testNumericDateStringsTruncateFractionsWithoutRoundingOrSaturating(): void
    {
        $p = new CasterProvider();
        $unix = $p->provide('date:U');
        self::assertNotNull($unix);
        self::assertSame('1', $unix->cast('1.999999999999999999999'));
        self::assertSame('0', $unix->cast('-.5'));
        self::assertSame('2208988800', $unix->cast('+2.2089888005e9'));
        self::assertSame('9223372036854775807', $unix->cast('9223372036854775807'));
    }

    public function testExponentsAndPaddingDoNotLoseWholeSeconds(): void
    {
        $unix = (new CasterProvider())->provide('date:U');
        self::assertNotNull($unix);
        self::assertSame('1', $unix->cast('1.999999999999999999999e0'));
        self::assertSame('-1', $unix->cast('-1999999999999999999999E-21'));
        self::assertSame('9223372036854775807', $unix->cast('9.223372036854775807e18'));
        self::assertSame('0', $unix->cast('1e-999'));
        self::assertSame('0', $unix->cast('0e99999999999999999'));
        self::assertSame('1', $unix->cast(str_repeat('0', 40) . '1'));
        self::assertSame('1000', $unix->cast('.01e5'));
    }

    public function testExplicitFormatTakesPrecedenceOverNumericTimestampParsing(): void
    {
        $provider = new CasterProvider();
        self::assertSame('20240229', $provider->provide('date:U')?->cast('20240229'));
        self::assertSame('2024-02-29', $provider->provide('datetime:Ymd|date')?->cast('20240229'));
        self::assertSame('1970-01-01 09:30:00', $provider->provide('datetime:H:i|date:Y-m-d H:i:s')?->cast('09:30'));
    }

    public function testTimestampUsesTheSameClockConversionsAsDatetime(): void
    {
        $p = new CasterProvider();
        $timestamp = $p->provide('timestamp');
        $datetime = $p->provide('datetime');
        self::assertNotNull($timestamp);
        self::assertNotNull($datetime);
        foreach (['12.9', '-12.9', '1.29e1', -1.5, '2026-01-01 +2 days'] as $input) {
            $instant = $datetime->cast($input);
            self::assertInstanceOf(DateTimeImmutable::class, $instant);
            self::assertSame($instant->getTimestamp(), $timestamp->cast($input));
        }
    }

    public function testTimestampHandlesThePlatformLimit(): void
    {
        $caster = (new CasterProvider())->provide('timestamp');
        self::assertNotNull($caster);
        if (PHP_INT_SIZE === 4) {
            $this->expectException(CasterException::class);
            $caster->cast('2040-01-01T00:00:00Z');
        } else {
            self::assertSame(2208988800, $caster->cast('2040-01-01T00:00:00Z'));
        }
    }

    public function testDateParsesStringsAndUnixSecondsBeforeFormatting(): void
    {
        $date = new Date();
        self::assertSame('2026-12-17', $date->cast('17.12.2026'));
        self::assertSame('1970-01-01', $date->cast(0));
        self::assertSame('1969-12-31', $date->cast('-1'));
        self::assertSame('01.500000', (new Date('s.u'))->cast(1.5));
        self::assertSame('17.12.2026', (new Date('d.m.Y'))->cast('2026-12-17'));
    }

    public function testDateUsesTheFactoryZoneForTextAndKeepsTheZoneOfAnObject(): void
    {
        $provider = new CasterProvider();
        $date = $provider->provide('date');
        self::assertNotNull($date);
        $input = '2026-12-17T00:01:00+02:00';
        self::assertSame('2026-12-16', $date->cast($input));
        self::assertSame('2026-12-17', $date->cast(new DateTimeImmutable($input)));
    }

    public function testFormattingDoesNotMutateTheInputObject(): void
    {
        $p = new CasterProvider();
        $value = new \DateTime('2026-01-01 01:05:06.123456+02:00');

        self::assertSame('01.01.2026', $p->provide('date:d.m.Y')?->cast($value));
        self::assertSame('Jan 1, 2026 01:05', $p->provide('date:M j, Y H:i')?->cast($value));
        self::assertSame('2025-12-31T23:05:06+00:00', $p->provide('date:rfc3339')?->cast($value));
        self::assertSame('2026-01-01T01:05:06+02:00', $p->provide('date:iso8601')?->cast($value));
        self::assertSame('2026-01-01T01:05:06+02:00', $p->provide('date:c')?->cast($value));
        self::assertSame('01:05:06.123456 +02:00', $value->format('H:i:s.u P'));
    }

    public function testDateWorksWithNullableAndMappedValues(): void
    {
        $p = new CasterProvider();
        $nullable = $p->provide('?date:rfc3339');
        self::assertNotNull($nullable);
        self::assertNull($nullable->cast(null));
        self::assertSame('2024-02-29T00:00:00+00:00', $nullable->cast('29.02.2024'));
        self::assertSame('29.02.2024', $p->provide('date:d.m.Y')?->cast('2024-02-29 12:30:45'));
        self::assertSame(['2026-02-01', null, '1970-01-01'], $p->provide('map:?date')?->cast(['1.2.2026', null, 0]));
        $optional = $p->provide('nullable|?date');
        self::assertNotNull($optional);
        self::assertNull($optional->cast(''));
    }

    public function testInputFormatConvertsWithoutRequiringCanonicalSpelling(): void
    {
        $p = new CasterProvider();
        foreach ([
            'd.m.Y' => '1.2.2026',
            'j.n.Y' => '01.02.2026',
            '!d.m.Y' => '1.2.2026',
            'd#m#Y' => '1/2/2026',
        ] as $format => $input) {
            $result = $p->provide('datetime:' . $format)?->cast($input);
            self::assertInstanceOf(DateTimeImmutable::class, $result);
            self::assertSame('2026-02-01', $result->format('Y-m-d'));
        }
    }

    public function testOnlyAnExplicitInputFormatChangesHowAmbiguousTextIsRead(): void
    {
        $p = new CasterProvider();
        self::assertSame('04.03.2026', $p->provide('date:d.m.Y')?->cast('03/04/2026'));
        self::assertSame('03.04.2026', $p->provide('datetime:d/m/Y|date:d.m.Y')?->cast('03/04/2026'));
    }

    public function testClockConvertsTimeOnlyRelativeAndFractionalInputs(): void
    {
        $p = new CasterProvider();
        self::assertSame('2024-02-29 09:30:00', $p->provide('date:Y-m-d H:i:s')?->cast('2024-02-29 09:30'));
        self::assertSame('2024-03-01', $p->provide('date')?->cast('2024-02-29 +1 day'));
        self::assertSame('1970-01-01 00:00:01.500000', $p->provide('date:Y-m-d H:i:s.u')?->cast(1.5));
        self::assertSame(-2, $p->provide('timestamp')?->cast(-1.5));
        self::assertSame(0, $p->provide('timestamp')?->cast('1.1.1970'));
    }

    public function testFormatCanIncludeACommaWithSurroundingSpaces(): void
    {
        $provider = new CasterProvider();
        $instant = $provider->provide('datetime:M d, Y')?->cast('Dec 17, 2026');
        self::assertInstanceOf(DateTimeImmutable::class, $instant);
        self::assertSame('2026-12-17', $instant->format('Y-m-d'));
        self::assertSame(['Dec 17, 2026'], $provider->provide('map:date:M d, Y')?->cast(['2026-12-17']));
    }

    public function testEmptyFormatIsAConfigurationError(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide('date:');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidFormats(): iterable
    {
        yield 'input' => ["datetime:Y\0m"];
        yield 'selection' => ["dates:Y\0m"];
        yield 'map' => ["map:date:Y\0"];
        yield 'pipeline' => ["datetime|date:Y\0"];
    }

    #[DataProvider('invalidFormats')]
    public function testNulInAFormatIsAlwaysAConfigurationError(string $definition): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide($definition);
    }

    public function testExplicitInputFormatsProduceMidnightOrAnInstantInUtc(): void
    {
        $provider = new CasterProvider();
        $date = $provider->provide('nullable|?datetime:d.m.Y');
        self::assertNotNull($date);
        self::assertNull($date->cast(''));
        $leap = $date->cast('29.02.2024');
        self::assertInstanceOf(DateTimeImmutable::class, $leap);
        self::assertSame('2024-02-29 00:00:00 +00:00', $leap->format('Y-m-d H:i:s P'));

        $instant = $provider->provide('datetime:Y-m-d H:iP')?->cast('2026-01-01 01:05+02:00');
        self::assertInstanceOf(DateTimeImmutable::class, $instant);
        self::assertSame('2025-12-31 23:05:00 +00:00', $instant->format('Y-m-d H:i:s P'));
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function invalidDates(): iterable
    {
        yield 'wide positive Unix overflow' => ['datetime', '9223372036854775808'];
        yield 'wide negative Unix overflow' => ['datetime', '-9223372036854775809'];
        yield 'wide exponential Unix overflow' => ['datetime', '1e25'];
        yield 'timestamp overflow' => ['timestamp', (string) PHP_INT_MAX . '0'];
        yield 'empty timestamp' => ['timestamp', ''];
        yield 'not a timestamp' => ['timestamp', 'not an instant'];
        yield 'nonexistent day' => ['datetime', '2026-04-31'];
        yield 'date rejects an invalid day' => ['date', '2026-04-31'];
        yield 'date rejects an unsupported type' => ['date:d.m.Y', []];
        yield 'date rejects a boolean' => ['date:rfc3339', false];
        yield 'invalid automatic time' => ['datetime', 'not-a-date'];
        yield 'blank' => ['date:d.m.Y', '  '];
        yield 'non leap year' => ['datetime:d.m.Y', '29.02.2025'];
        yield 'unexpected suffix' => ['datetime:Y-m-d', '2025-04-30!'];
        yield 'null byte' => ['datetime:Y-m-d', "2025-04-30\0"];
        yield 'not a string' => ['datetime:d.m.Y', 0];
    }

    #[DataProvider('invalidDates')]
    public function testInvalidCalendarDateKeepsTheOriginalValue(string $name, mixed $input): void
    {
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);

        try {
            $caster->cast($input);
            self::fail('Invalid date accepted');
        } catch (CasterException $error) {
            self::assertSame($input, $error->value);
        }
    }

    public function testExplicitDateTimeFormatCannotBeEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide('datetime:');
    }
}
