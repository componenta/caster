<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\CasterNotFoundException;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\CasterProviderInterface;
use Componenta\Caster\ConfigProvider;
use Componenta\Caster\NullCasterProvider;
use Componenta\Config\ConfigKey;
use PHPUnit\Framework\TestCase;

final class CasterProviderTest extends TestCase
{
    public function testProvidesDefaultCasterByName(): void
    {
        $provider = new CasterProvider();
        $caster = $provider->provide('int');

        self::assertInstanceOf(CasterInterface::class, $caster);
        self::assertSame(42, $caster->cast('42'));
    }

    public function testTheProviderCanComposeACasterThatOnlyImplementsCast(): void
    {
        self::assertFalse(property_exists(CasterInterface::class, 'name'));
        $provider = new CasterProvider();
        $provider->register('bracket', static fn() => new class implements CasterInterface {
            public function cast(mixed $value): string
            {
                return '[' . (is_string($value) ? $value : '') . ']';
            }
        });

        $chain = $provider->provide('?trim|bracket');
        self::assertNotNull($chain);
        self::assertNull($chain->cast(null));
        self::assertSame('[ok]', $chain->cast(' ok '));
    }

    public function testRejectionCarriesInputAndCauseWithoutARegistrationName(): void
    {
        $cause = new \InvalidArgumentException('Out of range');
        $error = new CasterException('sensitive input', previous: $cause);
        self::assertSame('sensitive input', $error->value);
        self::assertSame($cause, $error->getPrevious());
        self::assertStringContainsString('string', $error->getMessage());
        self::assertStringNotContainsString('sensitive input', $error->getMessage());
        self::assertArrayNotHasKey('casterName', get_object_vars($error));
    }

    public function testReturnsNullForUnknownCaster(): void
    {
        self::assertNull((new CasterProvider())->provide('missing'));
    }

    public function testMissingCasterDiagnosticsKeepTheUnresolvedPart(): void
    {
        $provider = new NullCasterProvider();
        self::assertNull($provider->provide('int'));
        $missing = CasterNotFoundException::forName('int');
        self::assertSame('int', $missing->name);
        self::assertStringContainsString('int', $missing->getMessage());

        $pipe = 'trim|missing|bool';
        self::assertNull((new CasterProvider())->provide($pipe));
        $failure = CasterNotFoundException::forPipeSegment('missing', $pipe);
        self::assertSame('missing', $failure->name);
        self::assertStringContainsString($pipe, $failure->getMessage());
    }

    public function testUnknownExplicitHashAlgorithmIsAConfigurationError(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide('hash:missing');
    }

    public function testSupportsParameterizedCaster(): void
    {
        $caster = (new CasterProvider())->provide('clamp:10,20');

        self::assertInstanceOf(CasterInterface::class, $caster);
        self::assertSame(10.0, $caster->cast(5));
        self::assertSame(15.0, $caster->cast(15));
        self::assertSame(20.0, $caster->cast(25));
    }

    public function testSupportsPipelines(): void
    {
        $caster = (new CasterProvider())->provide('trim|lower');

        self::assertInstanceOf(CasterInterface::class, $caster);
        self::assertSame('hello', $caster->cast('  HELLO  '));
    }

    public function testNullSafePipelineLeavesNullUntouched(): void
    {
        $caster = (new CasterProvider())->provide('?int|bool');

        self::assertInstanceOf(CasterInterface::class, $caster);
        self::assertNull($caster->cast(null));
        self::assertTrue($caster->cast('1'));
    }

    public function testInvalidCastThrowsTypedException(): void
    {
        $caster = (new CasterProvider())->provide('int');

        $this->expectException(CasterException::class);

        $caster?->cast([]);
    }

    public function testConfigProviderRegistersCasterProviderContract(): void
    {
        $config = (new ConfigProvider())();
        $dependencies = $config[ConfigKey::DEPENDENCIES];
        self::assertIsArray($dependencies);
        $factories = $dependencies[ConfigKey::FACTORIES];
        self::assertIsArray($factories);
        $factory = $factories[CasterProviderInterface::class];
        self::assertIsCallable($factory);

        self::assertInstanceOf(CasterProviderInterface::class, $factory());
    }
}
