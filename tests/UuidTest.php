<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Identity\Uuid;
use PHPUnit\Framework\TestCase;

final class UuidTest extends TestCase
{
    private const string ID = 'ac848f3b-0bf1-4ad0-92c7-8ba3dc4a50cf';

    public function testMalformedTextInAListIdentifiesTheItemAndCause(): void
    {
        $caster = (new CasterProvider())->provide('map:?uuid');
        self::assertNotNull($caster);

        try {
            $caster->cast([null, self::ID, 'not-a-uuid']);
            self::fail('Malformed UUID accepted');
        } catch (CasterException $error) {
            self::assertSame('not-a-uuid', $error->value);
            self::assertInstanceOf(\InvalidArgumentException::class, $error->getPrevious());
        }
    }

    public function testOnlyTheGuardAcceptsNull(): void
    {
        $provider = new CasterProvider();
        self::assertSame([null], $provider->provide('map:?uuid')?->cast([null]));
        $caster = $provider->provide('uuid');
        self::assertNotNull($caster);

        $this->expectException(CasterException::class);
        $caster->cast(null);
    }

    public function testUuidCreatesAnIdentityAndPreservesItOnRepeatedConversion(): void
    {
        $caster = (new CasterProvider())->provide('uuid');
        self::assertNotNull($caster);
        $id = $caster->cast(strtoupper(self::ID));

        self::assertInstanceOf(Uuid::class, $id);
        self::assertSame(self::ID, $id->toString());
        self::assertSame($id, $caster->cast($id));
    }
}
