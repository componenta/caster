<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterProvider;
use Componenta\Caster\Temporal\Dates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatesContractTest extends TestCase
{
    public function testMalformedDateDoesNotAbortOrPolluteTheRestOfTheSelection(): void
    {
        $caster = new Dates();

        self::assertSame(['dates' => ['2026-06-26']], $caster->cast("0\0.03.2026, 26.06.2026,01.05.2024\0"));
        self::assertSame(['to' => '2024-02-29'], $caster->cast("\x0001.02.2024:29.02.2024"));
        self::assertSame([], $caster->cast("from:29.02.2024\0"));
    }

    public function testCustomDateSeparatorIsPartOfTheDate(): void
    {
        $caster = new Dates('Y:m:d');

        self::assertSame(['dates' => ['2024-02-29']], $caster->cast('2024:02:29'));
        self::assertSame(['from' => '2024-02-29', 'to' => '2024-03-01'], $caster->cast('2024:02:29:2024:03:01'));
        self::assertSame(['dates' => ['2024-02-29', '2024-03-01']], $caster->cast('2024:02:29,2024:03:01'));
    }

    public function testCommaInCustomFormatDoesNotBreakAList(): void
    {
        $caster = new Dates('M j, Y');
        self::assertSame(['dates' => ['2024-02-29', '2026-06-26']], $caster->cast('Feb 29, 2024, Jun 26, 2026'));
    }

    public function testDateWithTimeAndCommaSupportsRangesAndLists(): void
    {
        $caster = new Dates('M j, Y H:i');
        $from = 'Feb 29, 2024 11:15';
        $to = 'Mar 1, 2024 12:34';

        self::assertSame(['from' => '2024-02-29', 'to' => '2024-03-01'], $caster->cast("$from:$to"));
        self::assertSame(['dates' => ['2024-02-29', '2024-03-01']], $caster->cast("$from, $to"));
        self::assertSame(['to' => '2024-03-01'], $caster->cast("invalid:$to"));
    }

    public function testOffsetColonsArePartOfTheDateEvenWhenTheFormatHasNone(): void
    {
        $selection = new Dates('Y-m-dP');
        $from = '2024-02-29+02:00';
        $to = '2024-03-01-03:00';
        self::assertSame(['dates' => ['2024-02-28']], $selection->cast($from));
        self::assertSame(['from' => '2024-02-28', 'to' => '2024-03-01'], $selection->cast("$from:$to"));
        self::assertSame(['to' => '2024-03-01'], $selection->cast(":$to"));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function embeddedColons(): iterable
    {
        foreach (['O', 'P', 'p', 'T', 'e'] as $token) {
            yield "timezone $token" => ['Y-m-d' . $token, '2024-02-29+00:15', '2024-03-01-03:00'];
        }
        yield 'seconds in offset' => ['Y-m-dP', '2024-02-29+00:00:30', '2024-03-01-03:00:10'];
        yield 'flexible date separator' => ['Y#m#d', '2024:02:28', '2024:03:01'];
        yield 'any single byte' => ['Y?m?d', '2024:02:28', '2024:03:01'];
    }

    #[DataProvider('embeddedColons')]
    public function testClockSeparatorsDoNotSplitTheDateOrShiftItsDay(string $format, string $left, string $right): void
    {
        $selection = new Dates($format);
        self::assertSame(['dates' => ['2024-02-28']], $selection->cast($left));
        self::assertSame(['dates' => ['2024-02-28', '2024-03-01']], $selection->cast("$left,$right"));
        self::assertSame(['from' => '2024-02-28', 'to' => '2024-03-01'], $selection->cast("$left:$right"));
        self::assertSame(['to' => '2024-03-01'], $selection->cast("bad:$right"));
    }

    public function testAnInvalidListItemWithAColonDoesNotTurnTheListIntoARange(): void
    {
        self::assertSame(
            ['dates' => ['2024-02-29', '2024-03-01']],
            (new Dates())->cast('29.02.2024,bad:part,01.03.2024'),
        );
    }

    public function testFlexibleSeparatorsCanConsumeCommasInsideOneListItem(): void
    {
        $selection = new Dates('Y#m#d');
        self::assertSame(
            ['dates' => ['2024-02-29', '2024-03-01']],
            $selection->cast('2024,02,29,2024-03-01'),
        );
    }

    public function testRangeCannotSilentlySkipTextBetweenItsBounds(): void
    {
        $selection = new Dates('Y:m:d');
        self::assertSame(['from' => '2024-02-29'], $selection->cast('2024:02:29:bad:2024:03:01'));
        self::assertSame(['to' => '2024-03-01'], $selection->cast('bad:2024:03:01'));
        self::assertSame([], $selection->cast('2024:02:31:2024:04:31'));
    }

    public function testBlankFormatsAreRejectedAtLookup(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide('dates:   ');
    }

    public function testInvalidCalendarDatesAreOmitted(): void
    {
        $caster = new Dates();

        self::assertSame([], $caster->cast(''));
        self::assertSame([], $caster->cast('31.02.2026'));
        self::assertSame(['from' => '2024-02-29'], $caster->cast('29.02.2024:31.02.2026'));
        self::assertSame(['dates' => ['2026-06-26']], $caster->cast('31.02.2026,26.06.2026'));
    }

    public function testCalendarDateIsIndependentOfTheProcessTimezone(): void
    {
        $original = date_default_timezone_get();
        try {
            date_default_timezone_set('Pacific/Apia');
            self::assertSame(['dates' => ['2011-12-30']], (new Dates())->cast('30.12.2011'));
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function testSingleCustomDateFormatCanContainAComma(): void
    {
        self::assertSame(['dates' => ['2026-06-26']], (new Dates('M j, Y'))->cast('Jun 26, 2026'));
    }

    public function testSelectionKeepsEveryConvertibleDateInOrder(): void
    {
        $p = new CasterProvider();
        $caster = $p->provide('dates');
        self::assertNotNull($caster);
        self::assertSame(['dates' => ['2026-02-01', '2026-02-01']], $caster->cast('1.2.2026, 01.02.2026, 26.06.2026 reviewed'));
        self::assertSame(['from' => '2024-02-29'], $caster->cast('29.02.2024:'));
        self::assertSame(['to' => '2024-03-01'], $caster->cast('31.02.2024:01.03.2024'));
        self::assertSame([], $caster->cast('01.02.2026 reviewed'));
        $nullable = $p->provide('?dates:Y-m-d');
        self::assertNotNull($nullable);
        self::assertNull($nullable->cast(null));
    }

    public function testTheProviderPassesTheWholeFormatToTheSelectionParser(): void
    {
        $p = new CasterProvider();
        self::assertSame(['dates' => ['2026-09-10']], $p->provide('dates:Y-m-d')?->cast('2026-09-10'));
        $range = $p->provide('dates:M j, Y H:i');
        self::assertNotNull($range);
        self::assertSame(['from' => '2024-02-29', 'to' => '2024-03-01'], $range->cast('Feb 29, 2024 11:15:Mar 1, 2024 12:34'));
        self::assertSame(['to' => '2024-03-01'], $range->cast(':Mar 1, 2024 12:34'));
        self::assertSame(['from' => '2024-02-29'], $range->cast('Feb 29, 2024 11:15:'));
        self::assertSame(['dates' => ['2024-03-01']], $range->cast('bad, Mar 1, 2024 12:34'));
    }

    public function testSelectionUsesTheSameClockConversionAsDatetime(): void
    {
        $p = new CasterProvider();
        self::assertSame(['from' => '2024-02-01', 'to' => '2024-03-02'], $p->provide('dates:d#m#Y')?->cast('1/2/2024:2/3/2024'));
        self::assertSame(['dates' => ['2024-02-29']], $p->provide('dates:!d.m.Y')?->cast('29.2.2024'));
    }
}
