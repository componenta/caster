<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\Clamp;
use Componenta\Caster\Integer;
use Componenta\Caster\Round;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ScalarRangeContractTest extends TestCase
{
    public function testRoundingAndThenCastingPreservesNativeIntegers(): void
    {
        $integer = new Integer();
        foreach ([new Round(), new Round(2)] as $round) {
            foreach ([PHP_INT_MAX, PHP_INT_MAX - 1024, PHP_INT_MIN + 1] as $value) {
                self::assertSame($value, $integer->cast($round->cast($value)));
            }
        }
    }

    public function testRoundingRetainsOrdinaryFloatResults(): void
    {
        self::assertSame(7.0, (new Round())->cast(7));
        self::assertSame(2.68, (new Round(2))->cast(2.675));
        self::assertSame(20.0, (new Round(-1))->cast(17));
    }

    public function testClampRejectsAnUnorderedRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Clamp(20.0, 10.0);
    }

    public function testClampRejectsAnUnorderedValue(): void
    {
        $this->expectException(CasterException::class);
        (new Clamp(10.0, 20.0))->cast(NAN);
    }

    public function testClampPreservesSaturationForOrderedValues(): void
    {
        $caster = new Clamp(10.0, 20.0);

        self::assertSame(10.0, $caster->cast(-INF));
        self::assertSame(12.0, $caster->cast(12));
        self::assertSame(20.0, $caster->cast(INF));
    }
}
