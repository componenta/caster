<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CaseCastTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function names(): iterable
    {
        yield 'camel' => ['camel', 'ßTest', 'ßTest'];
        yield 'acronym' => ['camel', 'HTTPServer2Port', 'httpServer2Port'];
        yield 'combining mark' => ['snake', "e\u{301}Foo", "e\u{301}_foo"];
        yield 'accented capital' => ['kebab', "HTTPA\u{301}bc", "http-a\u{301}bc"];
        yield 'pascal' => ['pascal', 'user_ID', 'UserId'];
        yield 'train' => ['train', 'фамилия имя', 'Фамилия-Имя'];
        yield 'screaming' => ['screaming_snake', 'httpCode', 'HTTP_CODE'];
        yield 'dot' => ['dot', ' --user__id  ', 'user.id'];
        yield 'lower' => ['lower', 'ЁЖ', 'ёж'];
        yield 'upper' => ['upper', 'ёж', 'ЁЖ'];
        yield 'first lower' => ['lower_first', 'ЁЖ', 'ёЖ'];
        yield 'first upper' => ['upper_first', 'ёж', 'Ёж'];
        yield 'swap' => ['swap', 'Text 42!', 'tEXT 42!'];
        yield 'title' => ['title', 'HELLO World', 'Hello World'];
        yield 'sentence' => ['sentence', 'hELLO THeRE', 'Hello there'];
        yield 'no words' => ['camel', ' -- ', ''];
    }

    #[DataProvider('names')]
    public function testCaseConversionPreservesWordBoundaries(string $operation, string $input, string $expected): void
    {
        $caster = (new CasterProvider())->provide($operation);
        self::assertNotNull($caster);
        self::assertSame($expected, $caster->cast($input));
    }

    public function testMalformedUtf8ReportsTheFailingItem(): void
    {
        $caster = (new CasterProvider())->provide('map:?snake');
        self::assertNotNull($caster);
        try {
            $caster->cast([null, 'good', "\xFF"]);
            self::fail('Invalid UTF-8 was accepted.');
        } catch (CasterException $e) {
            self::assertSame("\xFF", $e->value);
        }
    }
}
