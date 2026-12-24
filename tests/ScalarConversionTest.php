<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Collection\CsvInt;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ScalarConversionTest extends TestCase
{
    public function testIntegerConversionUsesPhpScalarCasts(): void
    {
        $provider = new CasterProvider();
        self::assertSame(
            [PHP_INT_MIN, PHP_INT_MAX, 42, -7, 100, -1, 12, 0, 0, 1],
            $provider->provide('map:int')?->cast([
                (string) PHP_INT_MIN, (string) PHP_INT_MAX, '+042', '-7', ' 1e2 ', -1.9, '12abc', 'abc', '', true,
            ]),
        );
    }

    public function testIntegerConversionTruncatesFractionsTowardsZeroInScalarsAndArrays(): void
    {
        $inputs = [0.99, -0.99, 2.9, -2.9, (float) PHP_INT_MIN];
        $provider = new CasterProvider();

        foreach (['map:int', 'csv_int'] as $name) {
            self::assertSame([0, 0, 2, -2, PHP_INT_MIN], $provider->provide($name)?->cast($inputs));
        }
    }

    /** @return iterable<string, array{string, float}> */
    public static function unrepresentableIntegers(): iterable
    {
        foreach (['int', 'csv_int'] as $name) {
            foreach ([
                'infinity' => INF,
                'negative infinity' => -INF,
                'NaN' => NAN,
                'overflow' => -(float) PHP_INT_MIN,
                'underflow' => PHP_INT_MIN * 2.0,
            ] as $case => $number) {
                yield "$name $case" => [$name, $number];
            }
        }
    }

    #[DataProvider('unrepresentableIntegers')]
    public function testIntegerConversionReportsUnrepresentableFloats(string $name, float $number): void
    {
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);

        try {
            $caster->cast($name === 'int' ? $number : [1, $number]);
            self::fail('Returned an unrepresentable integer');
        } catch (CasterException $error) {
            if (is_nan($number)) {
                self::assertIsFloat($error->value);
                self::assertNan($error->value);
            } else {
                self::assertSame($number, $error->value);
            }
            self::assertNotNull($error->getPrevious());
        }
    }

    public function testFloatConversionUsesPhpScalarCasts(): void
    {
        $provider = new CasterProvider();
        self::assertSame(
            [12.5, 0.125, -3.0, 0.0, 0.0, INF],
            $provider->provide('map:float')?->cast(['12.5kg', ' 1.25e-1 ', -3, false, 'abc', INF]),
        );
    }

    public function testBooleanConversionNormalizesCaseAndSurroundingSpaces(): void
    {
        $provider = new CasterProvider();
        self::assertSame(
            [true, false, true, false, true, false, true, false, true, false, false],
            $provider->provide('map:bool')?->cast([
                ' TRUE ', 'FaLsE', ' On ', 'OFF', 'Yes', ' NO ', '1', "\t0", -2, 0, '  ',
            ]),
        );
    }

    public function testCsvUsesIntegerConversionForEachFieldIncludingEmptyOnes(): void
    {
        $csv = (new CasterProvider())->provide('csv_int');
        self::assertNotNull($csv);
        self::assertSame([], $csv->cast(''));
        self::assertSame([12, 0, -2, 100, 0, 0], $csv->cast('12abc,,-2.5, 1e2 ,abc,'));
        self::assertSame(['id' => 42, 7 => 0, 'ok' => 1], $csv->cast(['id' => '042', 7 => null, 'ok' => true]));
        self::assertSame([1, 3], (new CsvInt('::'))->cast('1,2::3'));
    }

    /** @return iterable<string, array{string, mixed, mixed}> */
    public static function unsupportedValues(): iterable
    {
        yield 'null integer' => ['int', null, null];
        yield 'array integer' => ['int', [], []];
        $object = new \stdClass();
        yield 'object float' => ['float', $object, $object];
        yield 'unknown boolean' => ['bool', ' sometimes ', ' sometimes '];
        yield 'float boolean' => ['bool', 0.5, 0.5];
        yield 'scalar instead of CSV' => ['csv_int', 42, 42];
        yield 'first unsupported array item' => ['csv_int', ['12abc', [], $object], []];
    }

    #[DataProvider('unsupportedValues')]
    public function testConversionFailureRetainsTheOriginalValue(string $name, mixed $input, mixed $rejected): void
    {
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);

        try {
            $caster->cast($input);
            self::fail('Expected a conversion failure');
        } catch (CasterException $error) {
            self::assertSame($rejected, $error->value);
        }
    }
}
