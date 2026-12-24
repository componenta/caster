<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CollectionCastTest extends TestCase
{
    public function testExceptRemovesOnlyTheNamedTopLevelKeys(): void
    {
        $profile = ['id' => 3, 'password' => 'secret', 'data' => ['id' => 5], 7 => false];
        $caster = (new CasterProvider())->provide('except:id,password,unknown');
        self::assertSame(['data' => ['id' => 5], 7 => false], $caster?->cast($profile));
    }

    public function testPluckExtractsOneFieldPerRowAndKeepsMissingPositions(): void
    {
        $provider = new CasterProvider();
        $rows = [['id' => 1], [], (object) ['id' => 0], new \ArrayObject(['id' => 5])];
        self::assertSame([1, null, 0, 5], $provider->provide('pluck:id')?->cast($rows));
        self::assertSame(
            [42, 0],
            $provider->provide('decode:json|pluck:id|without_null|map:int|unique')
                ?->cast('[{"id":"42"},{},{"id":0},{"id":42}]'),
        );
    }

    public function testUnreadableFieldProducesACasterError(): void
    {
        $rows = [new class { public int $id; }];
        $caster = (new CasterProvider())->provide('pluck:id');
        self::assertNotNull($caster);

        try {
            $caster->cast($rows);
            self::fail('Uninitialized property read');
        } catch (CasterException $error) {
            self::assertInstanceOf(\Error::class, $error->getPrevious());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function invalidFields(): iterable
    {
        yield 'missing name' => ['pluck'];
        yield 'no exclusions' => ['except'];
        yield 'empty exclusion' => ['except:id,'];
        yield 'too many names' => ['pluck:id,name'];
    }

    #[DataProvider('invalidFields')]
    public function testRejectsInvalidFieldConfiguration(string $definition): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide($definition);
    }

    public function testFilteringKeepsZeroAndFalseAndPreservesTheShapeOfTheArray(): void
    {
        $provider = new CasterProvider();
        $values = [1, null, '', 0, '0', false, []];
        self::assertSame([1, '', 0, '0', false, []], $provider->provide('without_null')?->cast($values));
        self::assertSame([1, 0, '0', false, []], $provider->provide('without_empty')?->cast($values));
        $row = ['active' => false, 'name' => '', 'missing' => null, 'id' => 0];
        self::assertSame(['active' => false, 'id' => 0], $provider->provide('without_empty')?->cast($row));
        self::assertSame(['active' => false, 'name' => '', 'id' => 0], $provider->provide('without_null')?->cast($row));
        self::assertSame([1, 0], $provider->provide('csv|without_empty|map:int|unique')?->cast('1, ,0,1,'));
    }

    public function testListUnifiesSingleAndRepeatedParametersAndValuesDropsKeysOnly(): void
    {
        $provider = new CasterProvider();
        $ids = $provider->provide('list|map:int');
        self::assertNotNull($ids);
        self::assertSame([7], $ids->cast('7'));
        self::assertSame([7, 0], $ids->cast([4 => '7', 9 => '0']));
        self::assertSame([], $ids->cast([]));
        self::assertSame([null], $provider->provide('list')?->cast(null));
        self::assertSame([false, null], $provider->provide('values')?->cast(['a' => false, 'b' => null]));
    }

    /** @return iterable<string, array{string}> */
    public static function requireArrays(): iterable
    {
        yield 'values' => ['values'];
        yield 'except' => ['except:id'];
        yield 'pluck' => ['pluck:id'];
        yield 'remove null' => ['without_null'];
        yield 'remove blanks' => ['without_empty'];
    }

    #[DataProvider('requireArrays')]
    public function testRejectsNonArrays(string $name): void
    {
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);

        $this->expectException(CasterException::class);
        $caster->cast('not an array');
    }

    public function testArrayUsesComponentaRepresentationsAndKeepsIteratorKeys(): void
    {
        $caster = (new CasterProvider())->provide('array');
        self::assertNotNull($caster);
        $record = new class implements \Componenta\Arrayable\Arrayable {
            public function toArray(): array
            {
                return ['id' => 42];
            }
        };
        self::assertSame(['id' => 42], $caster->cast($record));
        self::assertSame([9 => 'row'], $caster->cast(new \ArrayIterator([9 => 'row'])));
    }

    public function testAnIteratorFailureDoesNotReturnAPartialArray(): void
    {
        $cause = new \RuntimeException('Cannot read the next row');
        $rows = (static function () use ($cause): \Generator {
            yield 'first';
            throw $cause;
        })();
        $caster = (new CasterProvider())->provide('array');
        self::assertNotNull($caster);
        try {
            $caster->cast($rows);
            self::fail('Expected the read to fail');
        } catch (CasterException $error) {
            self::assertSame($rows, $error->value);
            self::assertSame($cause, $error->getPrevious());
        }
    }
}
