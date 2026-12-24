<?php

declare(strict_types=1);

namespace Componenta\Caster\Tests;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterProvider;
use Componenta\Stdlib\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TextCastTest extends TestCase
{
    public function testExplicitAndShortNamesSupportEveryAvailableHashAlgorithm(): void
    {
        $provider = new CasterProvider();
        foreach (hash_algos() as $algorithm) {
            $hash = $provider->provide($algorithm)?->cast('abc');
            self::assertInstanceOf(Hash::class, $hash, $algorithm);
            self::assertSame($algorithm, $hash->algorithm);
            self::assertSame(hash($algorithm, 'abc', true), $hash->bytes, $algorithm);
            self::assertEquals([$hash], $provider->provide('map:hash:' . $algorithm)?->cast(['abc']), $algorithm);
        }
    }

    public function testHashKeepsItsDefaultAlgorithmAndSupportsBinaryStrings(): void
    {
        $provider = new CasterProvider();
        $hash = $provider->provide('hash')?->cast("a\0\xff");
        self::assertInstanceOf(Hash::class, $hash);
        self::assertSame('md5', $hash->algorithm);
        self::assertSame(md5("a\0\xff"), $hash->hex);
        self::assertEquals(Hash::compute('abc'), $provider->provide('hash: SHA256')?->cast('abc'));
        self::assertNull($provider->provide('?hash')?->cast(null));
    }

    public function testHashCanBeEncodedWithItsAlgorithmOrConvertedToHex(): void
    {
        $provider = new CasterProvider();
        $hex = hash('sha256', '');
        self::assertSame($hex, $provider->provide('hash:sha256|string')?->cast(''));
        $json = $provider->provide('sha256|encode:json')?->cast('');
        self::assertIsString($json);
        self::assertSame(['algorithm' => 'sha256', 'hex' => $hex], json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    public function testDigitsKeepsLeadingZerosAndOnlyAsciiDigits(): void
    {
        $caster = (new CasterProvider())->provide('digits');
        self::assertNotNull($caster);
        self::assertSame('0071234', $caster->cast(' +00 (7) 12-34 '));
        self::assertSame('', $caster->cast('нет цифр ١２'));
        self::assertSame('0', $caster->cast('0'));
    }

    public function testSquishRemovesSurroundingAndCollapsesInternalUnicodeWhitespace(): void
    {
        $provider = new CasterProvider();
        $caster = $provider->provide('squish');
        self::assertNotNull($caster);
        self::assertSame('Иван Петров', $caster->cast("\t Иван\u{00a0}\u{2003}\nПетров\u{202f}"));
        self::assertSame('', $caster->cast('  '));
        self::assertSame('0', $caster->cast(' 0 '));
        self::assertSame(['one two', null], $provider->provide('map:?squish')?->cast(["one\t two", null]));
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function invalidText(): iterable
    {
        yield 'malformed UTF-8' => ['squish', "\xff"];
        yield 'squish expects text' => ['squish', ['text']];
        yield 'digits expects text' => ['digits', 123];
        yield 'hash expects text' => ['hash:sha256', ['abc']];
    }

    #[DataProvider('invalidText')]
    public function testInvalidTextDoesNotSilentlyBecomeAnEmptyString(string $name, mixed $input): void
    {
        $caster = (new CasterProvider())->provide($name);
        self::assertNotNull($caster);

        $this->expectException(CasterException::class);
        $caster->cast($input);
    }
}
