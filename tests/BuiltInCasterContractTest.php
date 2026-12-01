<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterExceptionInterface;
use Componenta\Caster\CasterProvider;
use Componenta\Caster\Lower;
use Componenta\Caster\Upper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BuiltInCasterContractTest extends TestCase
{
    public function testRegistrationReplacesTheFactoryForFutureLookups(): void
    {
        $provider = new CasterProvider();
        $provider->register('normalize', static fn () => new Lower());
        $oldCaster = $provider->provide('normalize');

        self::assertSame('mixed', $oldCaster->cast('MiXeD'));

        $provider->register('normalize', static fn () => new Upper());

        self::assertSame('MIXED', $provider->provide('normalize')->cast('MiXeD'));
        self::assertSame('mixed', $oldCaster->cast('MiXeD'));
    }

    /** @return iterable<string, array{string, mixed, mixed}> */
    public static function validInputs(): iterable
    {
        yield 'named pipeline keeps order' => ['strip_tags|trim|upper', ' <b>hi</b> ', 'HI'];
        yield 'base64 decodes binary' => ['base64', 'AAE=', "\0\1"];
        yield 'JSON feeds mapped list' => ['json|map:int', '["2","7"]', [2, 7]];
        yield 'CSV preserves numeric zero' => ['csv_int|unique', '0,2,0,-2', [0, 2, -2]];
        yield 'string boolean has text representation' => ['string', false, 'false'];
        yield 'round after absolute value' => ['abs|round:2', '-4.375', 4.38];
        yield 'date list drops malformed entries' => ['date_filter', '29.02.2024,invalid,01.03.2024', ['dates' => ['2024-02-29', '2024-03-01']]];
        yield 'date range supports an omitted bound' => ['date_filter', ':01.03.2024', ['to' => '2024-03-01']];
        yield 'named hash uses the requested algorithm' => ['sha256', 'abc', hash('sha256', 'abc')];
        yield 'nullable wrapper preserves null' => ['?map:int', null, null];
    }

    #[DataProvider('validInputs')]
    public function testBuiltInCastersThroughTheirPublicDefinitions(string $definition, mixed $input, mixed $expected): void
    {
        $caster = (new CasterProvider())->provide($definition);
        self::assertNotNull($caster);
        self::assertSame($expected, $caster->cast($input));
    }

    /** @return iterable<string, array{string, mixed, string, mixed}> */
    public static function invalidInputs(): iterable
    {
        yield 'invalid Base64' => ['base64', '###', 'base64', '###'];
        yield 'malformed JSON' => ['json|map:int', '{', 'json', '{'];
        yield 'mapping reports the rejected item' => ['map:int', ['2', []], 'int', []];
        yield 'unknown boolean spelling' => ['bool', 'maybe', 'bool', 'maybe'];
        yield 'string rejects arrays' => ['string', [], 'string', []];
        yield 'round rejects non-numeric text' => ['round:2', '1b', 'round', '1b'];
    }

    #[DataProvider('invalidInputs')]
    public function testInvalidInputReportsTheValueAndCaster(string $definition, mixed $input, string $failedCaster, mixed $rejected): void
    {
        $caster = (new CasterProvider())->provide($definition);
        self::assertNotNull($caster);

        try {
            $caster->cast($input);
            self::fail('Expected a caster exception');
        } catch (CasterExceptionInterface $error) {
            self::assertSame($failedCaster, $error->casterName);
            self::assertSame($rejected, $error->value);
        }
    }
}