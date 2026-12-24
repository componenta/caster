<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use PHPUnit\Framework\TestCase;

final class JsonCastTest extends TestCase
{
    public function testEncodeProducesReadableJsonAndPreservesFloatType(): void
    {
        $provider = new CasterProvider();
        $row = ['name' => 'Тест/1', 'score' => 1.0, 'enabled' => false];
        $encoder = $provider->provide('encode:json');
        self::assertNotNull($encoder);
        self::assertSame('{"name":"Тест/1","score":1.0,"enabled":false}', $encoder->cast($row));
        self::assertSame($row, $provider->provide('encode:json|decode:json')?->cast($row));
        self::assertSame('null', $encoder->cast(null));
    }

    public function testEncodingErrorsPreserveInputAndPreviousErrorState(): void
    {
        $caster = (new CasterProvider())->provide('encode:json');
        self::assertNotNull($caster);
        json_decode('{');

        try {
            $caster->cast(INF);
            self::fail('Non-finite number was encoded');
        } catch (CasterException $error) {
            self::assertSame(INF, $error->value);
            self::assertInstanceOf(\JsonException::class, $error->getPrevious());
            self::assertSame(JSON_ERROR_SYNTAX, json_last_error());
        } finally {
            json_decode('null');
        }
    }

    public function testSerializationErrorsRetainTheOriginalException(): void
    {
        $cause = new \RuntimeException('Unavailable');
        $object = new class($cause) implements \JsonSerializable {
            public function __construct(private \RuntimeException $error) {}
            public function jsonSerialize(): never
            {
                throw $this->error;
            }
        };

        try {
            (new CasterProvider())->provide('encode:json')?->cast($object);
            self::fail('Expected serialization failure');
        } catch (CasterException $error) {
            self::assertSame($cause, $error->getPrevious());
            self::assertSame($object, $error->value);
        }
    }

    public function testBothJsonDecodersPreserveLargeIdentifiersAsTextWithoutChangingSmallNumbers(): void
    {
        $json = '{"id":18446744073709551615,"nested":[-9223372036854775809,12,1.5]}';
        $expected = ['id' => '18446744073709551615', 'nested' => ['-9223372036854775809', 12, 1.5]];
        $provider = new CasterProvider();

        self::assertSame($expected, $provider->provide('decode:json')?->cast($json));
        self::assertSame($expected, $provider->provide('array')?->cast($json));
    }
}
