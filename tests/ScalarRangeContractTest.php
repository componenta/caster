<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Numeric\Clamp;
use Componenta\Caster\Scalar\Integer;
use Componenta\Caster\Numeric\Round;
use Componenta\Number\Exception\NumberOverflowException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ScalarRangeContractTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function invalidOptions(): iterable
    {
        yield 'non-numeric minimum' => ['clamp:low,10'];
        yield 'invalid maximum' => ['clamp:0,10px'];
        yield 'infinite maximum' => ['clamp:0,1e9999'];
        yield 'extra bound' => ['map:clamp:0,10,20'];
        yield 'extra precision' => ['round:2,3'];
        yield 'fractional precision' => ['round:2.5'];
        yield 'unknown precision' => ['round:many'];
        yield 'precision outside native integers' => ['round:' . PHP_INT_MAX . '0'];
    }

    #[DataProvider('invalidOptions')]
    public function testInvalidNumericOptionsCannotSilentlyChangeTheResult(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new CasterProvider())->provide($name);
    }

    public function testNumericOptionsStillAcceptSignedAndPaddedNumbers(): void
    {
        $provider = new CasterProvider();

        self::assertSame(20.0, $provider->provide('round:-01')?->cast(17));
        self::assertSame(1.24, $provider->provide('round:+02')?->cast(1.236));
        self::assertSame(-0.2, $provider->provide('clamp:-2e-1, +1.5')?->cast(-1));
    }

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

    public function testRoundingWholeNumbersDoesNotChangeTheLastSignificantDigitBeforeRounding(): void
    {
        $p = new CasterProvider();
        $edge = PHP_INT_MAX - 7;
        self::assertSame($edge, $p->provide('round:-1|int')?->cast($edge));
        self::assertSame(-$edge, $p->provide('round:-1|int')?->cast((string) -$edge));
        self::assertSame(PHP_INT_MAX, $p->provide('abs|int')?->cast((string) -PHP_INT_MAX));
        self::assertSame(PHP_INT_MAX, $p->provide('round|int')?->cast((string) PHP_INT_MAX));
    }

    public function testRoundingToTensDistinguishesAdjacentIntegersOnEachSideOfAHalf(): void
    {
        $base = PHP_INT_SIZE === 8 ? 9_007_199_254_741_000 : 2_147_483_600;
        $round = (new CasterProvider())->provide('map:round:-1|map:int');
        self::assertSame(
            [$base, $base + 10, -$base, -$base - 10],
            $round?->cast([$base + 4, $base + 5, -$base - 4, -$base - 5]),
        );
    }

    public function testRoundedIntegerOutsideThePlatformRangeRetainsTheInputAndCause(): void
    {
        try {
            (new Round(-1))->cast((string) PHP_INT_MAX);
            self::fail('Expected integer overflow');
        } catch (CasterException $error) {
            self::assertSame((string) PHP_INT_MAX, $error->value);
            self::assertInstanceOf(NumberOverflowException::class, $error->getPrevious());
        }
    }

    /** @return iterable<string, array{float, float}> */
    public static function invalidBounds(): iterable
    {
        yield 'reversed' => [20.0, 10.0];
        yield 'infinite lower' => [-INF, 0.0];
        yield 'infinite upper' => [0.0, INF];
        yield 'NaN' => [NAN, 1.0];
    }

    #[DataProvider('invalidBounds')]
    public function testClampRequiresFiniteOrderedBounds(float $min, float $max): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Clamp($min, $max);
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
