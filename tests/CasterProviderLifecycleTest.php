<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Lower;
use Componenta\Caster\Upper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CasterProviderLifecycleTest extends TestCase
{
    public function testReregisteringStringUpdatesTheDefaultMap(): void
    {
        $provider = new CasterProvider();
        $provider->register('string', static fn () => new Lower());

        $previousMap = $provider->provide('map');
        $cachedHash = $provider->provide('sha256');
        self::assertInstanceOf(CasterInterface::class, $previousMap);
        self::assertInstanceOf(CasterInterface::class, $cachedHash);
        self::assertSame($previousMap, $provider->provide('map'));

        $provider->register('string', static fn () => new Upper());

        $input = ['label' => 'MiXeD'];
        self::assertSame(['label' => 'MIXED'], $provider->provide('map')?->cast($input));
        self::assertSame(['label' => 'mixed'], $previousMap->cast($input));
        self::assertSame($cachedHash, $provider->provide('sha256'));
    }

    public function testClonedProviderBuildsParameterizedMapFromItsOwnRegistry(): void
    {
        $original = new CasterProvider();
        $original->register('string', static fn () => new Lower());

        $clone = clone $original;
        $clone->register('string', static fn () => new Upper());

        self::assertSame(['MIXED'], $clone->provide('map:string')?->cast(['MiXeD']));
        self::assertSame(['mixed'], $original->provide('map:string')?->cast(['MiXeD']));
    }

    /** @return iterable<string, array{string}> */
    public static function unresolvedMaps(): iterable
    {
        yield 'unknown item caster' => ['map:missing'];
        yield 'empty item caster' => ['map:'];
        yield 'nullable map' => ['?map:missing'];
        yield 'unknown nullable item caster in a pipeline' => ['json|map:?missing'];
    }

    #[DataProvider('unresolvedMaps')]
    public function testMapWithUnresolvableExplicitItemCasterReturnsNull(string $descriptor): void
    {
        self::assertNull((new CasterProvider())->provide($descriptor));
    }

    public function testMapStillSupportsAValidNullableItemCaster(): void
    {
        $provider = new CasterProvider();

        self::assertSame([null, 2], $provider->provide('map:?int')?->cast([null, '2']));
    }

    public function testRegisteredMapKeepsItsCacheAndReceivesOnlyParsedParameters(): void
    {
        $provider = new CasterProvider();
        $calls = [];
        $provider->register('map', static function (array $parameters) use (&$calls): CasterInterface {
            $calls[] = func_get_args();

            return new Upper();
        });

        $registered = $provider->provide('map');
        self::assertInstanceOf(CasterInterface::class, $registered);

        $provider->register('string', static fn () => new Lower());
        $clone = clone $provider;

        self::assertSame($registered, $provider->provide('map'));
        self::assertSame($registered, $clone->provide('map'));
        self::assertSame('MIXED', $clone->provide('map: first , second ')?->cast('MiXeD'));
        self::assertSame([[[]], [['first', 'second']]], $calls);
    }
}
