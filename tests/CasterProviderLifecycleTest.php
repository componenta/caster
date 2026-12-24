<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterInterface;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Case\Lower;
use Componenta\Caster\Case\Upper;
use Componenta\Caster\Scalar\DefaultValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CasterProviderLifecycleTest extends TestCase
{
    public function testRawArgumentsRetainSpacesInAMapAndInAPipeline(): void
    {
        $p = new CasterProvider();
        $p->registerRaw('literal', static fn(?string $text) => new DefaultValue($text ?? 'none'));

        self::assertSame(' a,b ', $p->provide('literal: a,b ')?->cast(null));
        self::assertSame([' a,b '], $p->provide('map:literal: a,b ')?->cast([null]));
        self::assertSame(' a,b ', $p->provide('nullable | literal: a,b ')?->cast(''));
        self::assertSame(['1970 '], $p->provide('list|map:date:Y ')?->cast(0));
    }

    public function testExtendingAnExistingGroupOnlyReplacesTheNamedOperations(): void
    {
        $p = new CasterProvider();
        $p->registerGroup('word', ['case' => Lower::class, 'same' => Upper::class]);
        $same = $p->provide('word:same');
        $p->registerRaw('format', static fn() => $p->provide('word:case'));
        $original = $p->provide('format');
        $p->registerGroup('word', ['case' => Upper::class]);

        self::assertSame('hi', $original?->cast('Hi'));
        self::assertSame('HI', $p->provide('format')?->cast('Hi'));
        self::assertNotNull($same);
        self::assertSame($same, $p->provide('word:same'));
    }

    public function testExactLookupIsIndependentOfSpacingBetweenPipelineSteps(): void
    {
        $p = new CasterProvider();
        $p->registerRaw('label', static fn() => $p->provide(' lower ') ?? new Lower());
        $old = $p->provide('label');
        self::assertNotNull($old);
        self::assertSame('hi', $old->cast('Hi'));

        $p->registerClass(' lower ', Upper::class);
        self::assertSame('HI', $p->provide('label')?->cast('Hi'));
        self::assertSame('hi', $old->cast('Hi'));
        self::assertSame('hi', $p->provide('trim | lower ')?->cast(' Hi '));
        self::assertSame(['hi'], $p->provide('map: lower ')?->cast(['Hi']));
    }

    /** @return iterable<string, array{string, string}> */
    public static function badGroupNames(): iterable
    {
        yield 'empty prefix' => ['', 'valid'];
        yield 'prefix with a colon' => ['word:case', 'valid'];
        yield 'nullable operation' => ['word', '?invalid'];
        yield 'pipeline operation' => ['word', 'a|b'];
    }

    #[DataProvider('badGroupNames')]
    public function testAnInvalidGroupDoesNotPartiallyRegisterOperations(string $prefix, string $operation): void
    {
        $p = new CasterProvider();
        try {
            $p->registerGroup($prefix, ['first' => Lower::class, $operation => Upper::class]);
            self::fail('Expected invalid group names to be rejected');
        } catch (\InvalidArgumentException) {
            self::assertNull($p->provide($prefix . ':first'));
        }
    }

    public function testGroupResolvesItsOperationBeforeParsingArgumentsOrFallingBackToThePrefix(): void
    {
        $provider = new CasterProvider();
        $provider->register('custom', static fn() => new Lower());
        $provider->registerGroup('custom', [
            'format' => static fn(array $args) => $args === ['a', 'b'] ? new Upper() : new Lower(),
        ]);

        self::assertSame(['OK'], $provider->provide('map:custom:format:a, b')?->cast(['ok']));
        self::assertNull($provider->provide('custom:unregistered'));
        self::assertSame('ok', $provider->provide('custom')?->cast('OK'));
        $provider->register('custom:format:a, b', static fn() => new Lower());
        self::assertSame('ok', $provider->provide('custom:format:a, b')?->cast('OK'));
    }

    public function testRegisteringAnotherCasterDoesNotRebuildTheCurrentOne(): void
    {
        $provider = new CasterProvider();
        $provider->register('normalize', static function () use ($provider): CasterInterface {
            $provider->register('shout', static fn () => new Upper());

            return new Lower();
        });

        $caster = $provider->provide('normalize');
        self::assertNotNull($caster);
        self::assertSame('MIXED', $provider->provide('shout')?->cast('MiXeD'));
        self::assertSame($caster, $provider->provide('normalize'));
    }

    public function testReplacingTheStringFactoryDuringLookupTakesEffectOnTheNextMap(): void
    {
        $provider = new CasterProvider();
        $provider->register('string', static function () use ($provider): CasterInterface {
            $provider->register('string', static fn () => new Upper());

            return new Lower();
        });

        $first = $provider->provide('map');
        self::assertNotNull($first);
        self::assertSame(['mixed'], $first->cast(['MiXeD']));
        self::assertSame('MIXED', $provider->provide('string')?->cast('MiXeD'));
        self::assertSame(['MIXED'], $provider->provide('map')?->cast(['MiXeD']));
        self::assertSame(['mixed'], $first->cast(['MiXeD']));
    }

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
        $currentMap = $provider->provide('map');
        self::assertNotNull($currentMap);
        self::assertSame(['label' => 'MIXED'], $currentMap->cast($input));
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
        yield 'unknown nullable item caster in a pipeline' => ['decode:json|map:?missing'];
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

    public function testCachedIndirectInputsAreReplacedEvenWhenTheMiddleFactoryWasAlreadyWarm(): void
    {
        $p = new CasterProvider();
        $p->register('string', static fn() => new Lower());
        $p->provide('map');
        $p->registerRaw('normalize', static fn() => $p->provide('map'));
        $before = $p->provide('normalize');
        self::assertNotNull($before);
        $p->register('string', static fn() => new Upper());
        self::assertSame(['A'], $p->provide('normalize')?->cast(['a']));
        self::assertSame(['a'], $before->cast(['A']));
    }

    public function testAFactoryCanRecoverAfterARecursiveDefinitionIsReplaced(): void
    {
        $p = new CasterProvider();
        $p->registerRaw('a', static fn() => $p->provide('b'));
        $p->registerRaw('b', static fn() => $p->provide('a'));
        try {
            $p->provide('a');
            self::fail('Recursive definition did not stop');
        } catch (\LogicException $error) {
            self::assertStringContainsString('Circular', $error->getMessage());
        }
        $p->register('b', static fn() => new Upper());
        self::assertSame('OK', $p->provide('a')?->cast('ok'));
    }

    public function testReservingAPrefixOnlyChangesLookupsThatUsedItsArguments(): void
    {
        $p = new CasterProvider();
        $p->register('custom', static fn() => new Lower());
        $p->registerRaw('bare', static fn() => $p->provide('custom'));
        $p->registerRaw('option', static fn() => $p->provide('custom:option'));
        $p->registerRaw('unrelated', static fn() => $p->provide('map:lower'));
        $unrelated = $p->provide('unrelated');
        $bare = $p->provide('bare');
        self::assertSame('ok', $p->provide('option')?->cast('OK'));

        $p->registerGroup('custom', ['other' => Upper::class]);

        self::assertNull($p->provide('option'));
        self::assertSame($bare, $p->provide('custom'));
        self::assertSame($bare, $p->provide('bare'));
        self::assertNotNull($unrelated);
        self::assertSame($unrelated, $p->provide('unrelated'));
    }

    public function testACircularParameterizedFactoryIsStoppedBeforeReentry(): void
    {
        $p = new CasterProvider();
        $calls = 0;
        $p->registerRaw('loop', static function (?string $arg) use ($p, &$calls): ?CasterInterface {
            return ++$calls === 1 ? $p->provide('loop:' . $arg) : null;
        });

        try {
            $p->provide('loop:one');
            self::fail('Recursive factory was called twice');
        } catch (\LogicException $error) {
            self::assertStringContainsString('loop:one', $error->getMessage());
        }
        self::assertSame(1, $calls);
        self::assertNull($p->provide('loop:one'));
    }

    public function testLegacyNamesDoNotMaskConfigurationErrors(): void
    {
        $p = new CasterProvider();
        foreach (['json', 'json_encode', 'case:lower', 'case:upper', 'value:uuid', 'value:phone:US', 'value:byte:bits', 'url_decode', 'base64', 'decode:url', 'datetime_format', 'datetime_format:Y-m-d', 'date_filter', 'date_selection', 'date_selection:Y-m-d', 'rfc3339'] as $name) {
            self::assertNull($p->provide($name), $name);
        }
    }
}
