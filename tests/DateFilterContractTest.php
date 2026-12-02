<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\DateFilter;
use PHPUnit\Framework\TestCase;

final class DateFilterContractTest extends TestCase
{
    public function testInvalidCalendarDatesAreOmitted(): void
    {
        $caster = new DateFilter();

        self::assertSame([], $caster->cast('31.02.2026'));
        self::assertSame(['from' => '2024-02-29'], $caster->cast('29.02.2024:31.02.2026'));
        self::assertSame(['dates' => ['2026-06-26']], $caster->cast('31.02.2026,26.06.2026'));
    }

    public function testCalendarDateIsIndependentOfTheProcessTimezone(): void
    {
        $original = date_default_timezone_get();
        try {
            date_default_timezone_set('Pacific/Apia');
            self::assertSame(['dates' => ['2011-12-30']], (new DateFilter())->cast('30.12.2011'));
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function testSingleCustomDateFormatCanContainAComma(): void
    {
        self::assertSame(['dates' => ['2026-06-26']], (new DateFilter('M j, Y'))->cast('Jun 26, 2026'));
    }

    public function testNativeFormatCanAllowTrailingText(): void
    {
        $caster = new DateFilter('d.m.Y+');

        self::assertSame(['dates' => ['2026-06-26']], $caster->cast('26.06.2026 reviewed'));
        self::assertSame([], $caster->cast('31.02.2026 reviewed'));
    }
}
