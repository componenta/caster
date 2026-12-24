<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterExceptionInterface;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Value\EnumValue;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;
use ValueError;

enum Status: string
{
    case Ready = 'ready';
}

enum Priority: int
{
    case Low = 0;
}

final class EnumValueTest extends TestCase
{
    public function testEnumValueExtractsTheExactBackingType(): void
    {
        $provider = new CasterProvider();
        self::assertSame(
            ['ready', 0],
            $provider->provide('map:enum_value')?->cast([Status::Ready, Priority::Low]),
        );
        self::assertSame('ready', $provider->provide('enum:' . Status::class . '|enum_value')?->cast('ready'));
    }

    public function testUnitEnumHasNoBackingValue(): void
    {
        $caster = (new CasterProvider())->provide('enum_value');
        self::assertNotNull($caster);

        $this->expectException(CasterExceptionInterface::class);
        $caster->cast(\RoundingMode::HalfAwayFromZero);
    }

    public function testAcceptsAnExactBackingValueOrTheCaseItself(): void
    {
        $provider = new CasterProvider();

        self::assertSame(Status::Ready, $provider->provide('enum:' . Status::class)?->cast('ready'));
        self::assertSame(Priority::Low, $provider->provide('enum:' . Priority::class)?->cast(0));
        self::assertSame(Status::Ready, (new EnumValue(Status::class))->cast(Status::Ready));
    }

    public function testRejectsACaseOfAnotherEnum(): void
    {
        $this->expectException(CasterExceptionInterface::class);
        (new EnumValue(Status::class))->cast(Priority::Low);
    }

    /** @return iterable<string, array{string, int|string, class-string<\Throwable>}> */
    public static function invalidValues(): iterable
    {
        yield 'unknown value' => [Status::class, 'absent', ValueError::class];
        yield 'wrong backing type' => [Priority::class, '0', TypeError::class];
    }

    /** @param class-string<\Throwable> $cause */
    #[DataProvider('invalidValues')]
    public function testFailedEnumCastReportsTheItemAndNativeCause(string $enum, int|string $input, string $cause): void
    {
        $caster = (new CasterProvider())->provide('map:enum:' . $enum);
        self::assertNotNull($caster);

        try {
            $caster->cast([$input]);
            self::fail('Expected an invalid enum value');
        } catch (CasterExceptionInterface $error) {
            self::assertSame($input, $error->value);
            self::assertInstanceOf($cause, $error->getPrevious());
        }
    }

    #[DataProvider('invalidTargets')]
    public function testRequiresABackedEnumWhenResolvingTheDefinition(string $target): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CasterProvider())->provide('enum:' . $target);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidTargets(): iterable
    {
        yield 'empty' => [''];
        yield 'missing' => ['MissingCasterEnum'];
        yield 'ordinary class' => [\stdClass::class];
        yield 'unit enum' => [\RoundingMode::class];
        yield 'interface' => [\BackedEnum::class];
        yield 'multiple enum names' => [Priority::class . ',' . Status::class];
    }
}
