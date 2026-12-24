<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodecTest extends TestCase
{
    /** @return iterable<string, array{string, mixed, string}> */
    public static function examples(): iterable
    {
        yield 'base32 padded' => ['base32', 'foo', 'MZXW6==='];
        yield 'base32 whole block' => ['base32', 'fooba', 'MZXW6YTB'];
        yield 'base32 binary' => ['base32', "\xFF", '74======'];
        yield 'base64' => ['base64', "\xFB\xFF", '+/8='];
        yield 'base64url' => ['base64url', "\xFB\xFF", '-_8'];
        yield 'empty bytes' => ['base64url', '', ''];
        yield 'hex' => ['hex', "\0\xFF", '00ff'];
        yield 'form' => ['form_url', 'a +b/', 'a+%2Bb%2F'];
        yield 'raw' => ['raw_url', 'a +b/', 'a%20%2Bb%2F'];
        yield 'special characters' => ['html', '<©>&', '&lt;©&gt;&amp;'];
        yield 'named entities' => ['html_entities', '©', '&copy;'];
        yield 'quoted printable' => ['quoted_printable', 'a=b', 'a=3Db'];
        yield 'csv' => ['csv', ['a', 'b,c', 'd"e', ''], '"a","b,c","d""e",""'];
        yield 'query' => ['query_string', ['a' => ['x y', '+']], 'a[0]=x%20y&a[1]=%2B'];
        yield 'json' => ['json', ['n' => 1.0], '{"n":1.0}'];
    }

    #[DataProvider('examples')]
    public function testBothDirectionsUseTheSameWireFormat(string $format, mixed $value, string $encoded): void
    {
        $provider = new CasterProvider();
        $encode = $provider->provide('encode:' . $format);
        $decode = $provider->provide('decode:' . $format);
        self::assertNotNull($encode);
        self::assertNotNull($decode);
        self::assertSame($encoded, $encode->cast($value));
        self::assertSame($value, $decode->cast($encoded));
    }

    /** @return iterable<string, array{string, mixed, mixed}> */
    public static function convertible(): iterable
    {
        yield 'short percent' => ['decode:raw_url', 'abc%A', 'abc%A'];
        yield 'literal percent' => ['decode:form_url', '20%+off', '20% off'];
        yield 'percent in query' => ['decode:query_string', 'a=%zz', ['a' => '%zz']];
        yield 'terminal soft break' => ['decode:quoted_printable', 'abc=', 'abc'];
        yield 'soft line break' => ['decode:quoted_printable', "a=\nb", 'ab'];
        yield 'literal equals' => ['decode:quoted_printable', 'a=zz', 'a=zz'];
        yield 'padded url' => ['decode:base64url', 'Zg==', 'f'];
        yield 'alternate spelling' => ['decode:base64url', 'Zh', 'f'];
        yield 'unpadded base32' => ['decode:base32', 'MZXW6', 'foo'];
        yield 'lowercase base32' => ['decode:base32', 'mzxw6===', 'foo'];
        yield 'base32 last digit' => ['decode:base32', 'MZXW7===', 'foo'];
        yield 'CSV space before quote' => ['decode:csv', 'a, "b,c"', ['a', 'b,c']];
        yield 'CSV record terminator' => ['decode:csv', "a,b\r\n", ['a', 'b']];
        yield 'embedded newline' => ['decode:csv', "a,b\nc,d", ['a', "b\nc", 'd']];
        yield 'last quoted field' => ['decode:csv', 'a,"b,c', ['a', 'b,c']];
        yield 'empty CSV' => ['decode:csv', '', []];
        yield 'empty row' => ['encode:csv', [], ''];
        yield 'named columns' => ['encode:csv', ['name' => 'Jo', 'count' => 3, 'blank' => null], '"Jo","3",""'];
        yield 'numeric query fields' => ['encode:query_string', ['page' => 2, 'active' => true], 'page=2&active=1'];
        yield 'nested query key' => ['encode:query_string', ['a' => ['b c' => 'd']], 'a[b%20c]=d'];
        yield 'nested query name' => ['decode:query_string', 'a[b%20c]=d', ['a' => ['b c' => 'd']]];
        yield 'list with empty fields' => ['decode:query_string', '&a[]=x&&a[]=y&', ['a' => ['x', 'y']]];
        yield 'encoded NUL in value' => ['decode:query_string', 'a=x%00y', ['a' => "x\0y"]];
        yield 'literal nested spaces' => ['decode:query_string', 'a[%20%20]=x', ['a' => ['  ' => 'x']]];
    }

    #[DataProvider('convertible')]
    public function testConversionDoesNotRequireTheCanonicalSpelling(string $name, mixed $input, mixed $expected): void
    {
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);
        self::assertSame($expected, $caster->cast($input));
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function invalid(): iterable
    {
        yield 'duplicate key' => ['decode:query_string', 'a=1&a=2'];
        yield 'truncated path' => ['decode:query_string', 'a[b]x=1'];
        yield 'normalized key' => ['decode:query_string', 'a.b=1'];
        yield 'nested collision' => ['decode:query_string', 'a[x]=1&a=2'];
        yield 'raw NUL truncates the value' => ['decode:query_string', "a=x\0y"];
        yield 'space becomes an append' => ['decode:query_string', 'a[+][id]=x'];
        yield 'encoded tab becomes an append' => ['decode:query_string', 'a[%09]=x'];
        yield 'NUL in nested name' => ['decode:query_string', 'a[x%00y]=1'];
        yield 'opening bracket without closing bracket' => ['decode:query_string', 'a[x=1'];
        yield 'too deep to decode' => ['decode:query_string', 'a' . str_repeat('[x]', 65) . '=1'];
        yield 'space key cannot round trip' => ['encode:query_string', ['a' => [' ' => 'x']]];
        yield 'tab key cannot round trip' => ['encode:query_string', ['a' => ['b' => ["\t" => 'x']]]];
        yield 'row needs an array' => ['encode:csv', 'a,b'];
        yield 'empty child' => ['encode:query_string', ['a' => []]];
        yield 'unrepresentable key' => ['encode:query_string', ['a.b' => '1']];
        yield 'object value' => ['encode:query_string', ['a' => new \stdClass()]];
        yield 'odd-length hex' => ['decode:hex', 'abc'];
        yield 'invalid hex digit' => ['decode:hex', '0x'];
        yield 'bad padding' => ['decode:base32', 'AAAAA===A'];
        yield 'no complete base32 byte' => ['decode:base32', 'A'];
        yield 'impossible base32 length' => ['decode:base32', 'AAA'];
        yield 'impossible base64url' => ['decode:base64url', '!'];
        yield 'bad digit' => ['decode:base32', '0A======'];
        yield 'malformed HTML text' => ['encode:html', "\xFF"];
    }

    #[DataProvider('invalid')]
    public function testMalformedInputNeverReturnsPartialData(string $key, mixed $input): void
    {
        $caster = (new CasterProvider())->provide($key);
        self::assertNotNull($caster);
        try {
            $caster->cast($input);
            self::fail('Expected rejection by ' . $key);
        } catch (CasterException $error) {
            self::assertSame($input, $error->value);
        }
    }

    public function testDecoderRestoresTheCallersErrorHandlerEvenOnFailure(): void
    {
        $seen = [];
        set_error_handler(static function (int $severity, string $message) use (&$seen): bool {
            $seen[] = $message;
            return true;
        });
        try {
            $p = new CasterProvider();
            foreach (['decode:hex' => 'xy', 'decode:query_string' => 'x=1&x=2'] as $name => $bad) {
                try {
                    $p->provide($name)?->cast($bad);
                    self::fail('Expected a conversion error');
                } catch (CasterException $e) {
                    self::assertSame($bad, $e->value);
                }
            }
            self::assertSame('A', $p->provide('decode:hex')?->cast('41'));
            trigger_error('caller', E_USER_NOTICE);
        } finally {
            restore_error_handler();
        }
        self::assertSame(['caller'], $seen);
    }

    public function testQueryStringRefusesTruncationAtTheConfiguredInputLimit(): void
    {
        $limit = (int) ini_get('max_input_vars');
        if ($limit < 1 || $limit > 100_000) {
            self::markTestSkipped('No bounded max_input_vars fixture for this PHP configuration.');
        }
        $caster = (new CasterProvider())->provide('decode:query_string');
        self::assertNotNull($caster);
        $this->expectException(CasterException::class);
        $caster->cast(str_repeat('a[]=1&', $limit) . 'a[]=2');
    }

    public function testQueryStringAllowsExactlySixtyFourNestedKeys(): void
    {
        $provider = new CasterProvider();
        $data = ['leaf' => 'x'];
        for ($i = 0; $i < 64; ++$i) {
            $data = ['a' => $data];
        }

        $wire = 'a' . str_repeat('[a]', 63) . '[leaf]=x';
        self::assertSame($wire, $provider->provide('encode:query_string')?->cast($data));
        if ((int) ini_get('max_input_nesting_level') >= 64) {
            self::assertSame($data, $provider->provide('decode:query_string')?->cast($wire));
        }

        $this->expectException(CasterException::class);
        $provider->provide('encode:query_string')?->cast(['a' => $data]);
    }
}
