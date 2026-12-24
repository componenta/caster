<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterExceptionInterface;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Collection\Csv;
use Componenta\Caster\Collection\CsvContains;
use Componenta\Caster\Collection\CsvInt;
use Componenta\Caster\Collection\Explode;
use Componenta\Caster\Case\Lower;
use Componenta\Caster\Case\Upper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BuiltInCasterContractTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function unsupportedArguments(): iterable
    {
        foreach ([
            'int:strict', 'float:strict', 'bool:strict', 'csv_int:strict',
            '?int:strict', 'map:bool:strict', 'trim|float:strict', 'csv_int:strict|unique',
            'int:', 'float:other', 'bool:0', 'csv_int:unknown',
            'string:extra', 'array:extra', 'nullable:extra', 'abs:extra', 'timestamp:extra', 'enum_value:extra',
            'trim:extra', 'squish:extra', 'digits:extra', 'strip_tags:extra',
            'list:extra', 'values:extra', 'without_null:extra', 'without_empty:extra', 'csv:extra', 'unique:extra',
            'hash:sha256,bad',
        ] as $definition) {
            yield $definition => [$definition];
        }
    }

    #[DataProvider('unsupportedArguments')]
    public function testUnsupportedArgumentsFailWhenResolvingTheDefinition(string $definition): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CasterProvider())->provide($definition);
    }

    /** @return iterable<string, array{string}> */
    public static function stringConversions(): iterable
    {
        yield 'single value' => ['string'];
        yield 'joining' => ['implode'];
        yield 'comparison' => ['unique'];
    }

    #[DataProvider('stringConversions')]
    public function testStringConversionFailureKeepsTheOriginalObjectAndCause(string $name): void
    {
        $cause = new \RuntimeException('Text unavailable');
        $item = new class($cause) implements \Stringable {
            public function __construct(private \RuntimeException $cause) {}

            public function __toString(): string
            {
                throw $this->cause;
            }
        };
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);

        try {
            $caster->cast($name === 'string' ? $item : ['a', $item]);
            self::fail('Expected string conversion to fail');
        } catch (CasterExceptionInterface $error) {
            self::assertSame($item, $error->value);
            self::assertSame($cause, $error->getPrevious());
        }
    }

    public function testUniqueKeepsTheFirstObjectWhenItsTextMatchesAScalar(): void
    {
        $item = new StringableTestValue('1');
        $caster = (new CasterProvider())->provide('unique');

        self::assertSame([$item, '01'], $caster?->cast([$item, 1, '01', true]));
    }

    /** @return iterable<string, array{\Closure(): object}> */
    public static function emptySeparators(): iterable
    {
        yield 'explode' => [static fn () => new Explode('')];
        yield 'csv' => [static fn () => new Csv('')];
        yield 'csv_int' => [static fn () => new CsvInt('')];
        yield 'csv_contains' => [static fn () => new CsvContains('a', '')];
    }

    #[DataProvider('emptySeparators')]
    public function testRejectsEmptySeparatorsBeforeCasting(\Closure $create): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $create();
    }

    public function testRegistrationReplacesTheFactoryForFutureLookups(): void
    {
        $provider = new CasterProvider();
        $provider->register('normalize', static fn () => new Lower());
        $oldCaster = $provider->provide('normalize');
        self::assertNotNull($oldCaster);

        self::assertSame('mixed', $oldCaster->cast('MiXeD'));

        $provider->register('normalize', static fn () => new Upper());

        $newCaster = $provider->provide('normalize');
        self::assertNotNull($newCaster);
        self::assertSame('MIXED', $newCaster->cast('MiXeD'));
        self::assertSame('mixed', $oldCaster->cast('MiXeD'));
    }

    #[DataProvider('jsonDecoders')]
    public function testJsonFailureKeepsTheCauseAndDoesNotChangeTheCallersJsonError(string $definition): void
    {
        $caster = (new CasterProvider())->provide($definition);
        self::assertNotNull($caster);
        json_decode('null');

        try {
            $caster->cast('{');
            self::fail('Expected malformed JSON');
        } catch (CasterExceptionInterface $error) {
            self::assertSame('{', $error->value);
            self::assertInstanceOf(\JsonException::class, $error->getPrevious());
            self::assertSame(JSON_ERROR_NONE, json_last_error());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function jsonDecoders(): iterable
    {
        yield 'array' => ['array'];
        yield 'decode:json' => ['decode:json'];
    }

    /** @return iterable<string, array{string, mixed, mixed}> */
    public static function validInputs(): iterable
    {
        yield 'named pipeline keeps order' => ['strip_tags|trim|upper', ' <b>hi</b> ', 'HI'];
        yield 'URL form decoding distinguishes spaces and encoded plus signs' => ['decode:form_url', 'a+b%2Bc', 'a b+c'];
        yield 'multibyte case conversion' => ['trim|lower', ' ЁЖ ', 'ёж'];
        yield 'string keeps leading zeroes' => ['string', '007', '007'];
        yield 'decimal as string' => ['string', 1.25, '1.25'];
        yield 'stringable input' => ['string', new StringableTestValue('a'), 'a'];
        yield 'boolean false remains false' => ['bool', false, false];
        yield 'case-insensitive boolean' => ['bool', 'YeS', true];
        yield 'negative boolean spelling' => ['bool', 'off', false];
        yield 'float passes through' => ['float', 2.5, 2.5];
        yield 'float uses native scalar conversion' => ['float', '-1.5e2', -150.0];
        yield 'default after normalization' => ['nullable|default:missing', 'null', 'missing'];
        yield 'zero survives default' => ['default:missing', '0', '0'];
        yield 'empty input uses default' => ['default:missing', '', 'missing'];
        yield 'comma in literal default' => ['default:Hello, world', null, 'Hello, world'];
        yield 'separator includes a space' => ['implode:, ', ['a', 'b'], 'a, b'];
        yield 'space before pipe is part of the separator' => ['implode:, |upper', ['a', 'b'], 'A, B'];
        yield 'literal comma separates fields' => ['explode:,', 'a,b', ['a', 'b']];
        yield 'comma in a field of an array' => ['csv_contains:a,b', ['a,b'], true];
        yield 'array preserves keys' => ['array', [3 => 'a'], [3 => 'a']];
        yield 'JSON preserves parsed array' => ['decode:json', [false, null], [false, null]];
        yield 'explode preserves array' => ['explode', ['a,b'], ['a,b']];
        yield 'date upper bound' => ['dates', 'to:29.02.2024', ['to' => '2024-02-29']];
        yield 'prepared dates' => ['dates', ['from' => '2024-02-29'], ['from' => '2024-02-29']];
        yield 'empty join separator is valid' => ['implode:', ['a', 'b'], 'ab'];
        yield 'CSV trims fields' => ['csv', ' a, b ,,0 ', ['a', 'b', '', '0']];
        yield 'empty CSV has no fields' => ['csv_contains:', '', false];
        yield 'CSV matches a trimmed field' => ['csv_contains:a', ' a, b', true];
        yield 'CSV compares array entries strictly' => ['csv_contains:1', [1], false];
        yield 'explode preserves whitespace' => ['explode:;', ' a; b ', [' a', ' b ']];
        yield 'base64 decodes binary' => ['decode:base64', 'AAE=', "\0\1"];
        yield 'JSON feeds mapped list' => ['decode:json|map:int', '["2","7"]', [2, 7]];
        yield 'JSON keeps a scalar' => ['decode:json', 'false', false];
        yield 'array wraps a JSON scalar' => ['array', 'false', [false]];
        yield 'array accepts public properties' => ['array', (object) ['value' => 42], ['value' => 42]];
        yield 'map forwards both bounds' => ['map:clamp:10, 20', [5, 30], [10.0, 20.0]];
        yield 'map forwards every key' => [
            'decode:json|map:keys:id,name',
            '[{"id":1,"name":"A","extra":false}]',
            [['id' => 1, 'name' => 'A']],
        ];
        yield 'CSV preserves numeric zero' => ['csv_int|unique', '0,2,0,-2', [0, 2, -2]];
        yield 'integer CSV keeps array keys' => ['csv_int', ['id' => '07', 'ok' => true], ['id' => 7, 'ok' => 1]];
        yield 'join uses PHP scalar text' => ['implode:;', [0, true, false, null, 'x'], '0;1;;;x'];
        yield 'unique keeps the first matching value' => ['unique', ['id' => 1, '1', 0, '0', false, null], [1, 0, false]];
        yield 'string boolean has text representation' => ['string', false, 'false'];
        yield 'round after absolute value' => ['abs|round:2', '-4.375', 4.38];
        yield 'date list drops malformed entries' => ['dates', '29.02.2024,invalid,01.03.2024', ['dates' => ['2024-02-29', '2024-03-01']]];
        yield 'date range supports an omitted bound' => ['dates', ':01.03.2024', ['to' => '2024-03-01']];
        yield 'named hash converts to hexadecimal' => ['sha256|string', 'abc', hash('sha256', 'abc')];
        yield 'nullable wrapper preserves null' => ['?map:int', null, null];
        yield 'null after normalization skips the remaining pipeline' => ['nullable|?int|bool', '', null];
        yield 'null guard also passes zero to the rest of the pipeline' => ['nullable | ?int | bool', '0', false];
    }

    #[DataProvider('validInputs')]
    public function testBuiltInCastersThroughTheirPublicDefinitions(string $definition, mixed $input, mixed $expected): void
    {
        $caster = (new CasterProvider())->provide($definition);
        self::assertNotNull($caster);
        self::assertSame($expected, $caster->cast($input));
    }

    /** @return iterable<string, array{string, mixed, mixed}> */
    public static function invalidInputs(): iterable
    {
        foreach ([
            'abs', 'array', 'decode:base64', 'bool', 'float', 'csv', 'csv_contains', 'csv_int', 'dates',
            'explode', 'hash', 'implode', 'decode:json', 'keys', 'lower', 'map', 'string', 'strip_tags', 'trim',
            'unique', 'upper', 'decode:form_url',
        ] as $definition) {
            yield "$definition needs an explicit null guard" => [$definition, null, null];
        }
        yield 'invalid Base64' => ['decode:base64', '###', '###'];
        yield 'malformed JSON' => ['decode:json|map:int', '{', '{'];
        yield 'mapping reports the rejected item' => ['map:int', ['2', []], []];
        yield 'unknown boolean spelling' => ['bool', 'maybe', 'maybe'];
        yield 'string rejects arrays' => ['string', [], []];
        yield 'nested array cannot be joined as text' => ['implode', ['ok', []], []];
        yield 'unique rejects nested arrays' => ['unique', [[1], [2]], [1]];
        $object = new \stdClass();
        yield 'non-stringable item in join' => ['implode', [$object], $object];
        yield 'non-stringable item in unique' => ['unique', [$object], $object];
        yield 'non-numeric object in integer CSV' => ['csv_int', [$object], $object];
        yield 'byte cannot take a boolean' => ['byte', true, true];
        yield 'round rejects non-numeric text' => ['round:2', '1b', '1b'];
    }

    #[DataProvider('invalidInputs')]
    public function testInvalidInputReportsTheRejectedValue(string $definition, mixed $input, mixed $rejected): void
    {
        $caster = (new CasterProvider())->provide($definition);
        self::assertNotNull($caster);

        try {
            $caster->cast($input);
            self::fail('Expected a caster exception');
        } catch (CasterExceptionInterface $error) {
            self::assertSame($rejected, $error->value);
        }
    }
}

final readonly class StringableTestValue implements \Stringable
{
    public function __construct(private string $value) {}

    public function __toString(): string
    {
        return $this->value;
    }
}
