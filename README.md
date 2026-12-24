# Componenta Caster

[Русский](README.ru.md)

Resolve a caster by name, apply it to a value or chain multiple operations. The same definitions work in Componenta DI attributes and Cycle `DataFetcher` mappings.

```bash
composer require componenta/caster
```

Requires PHP 8.5+ with `mbstring` and `filter`. Composer installs the Componenta value libraries and libphonenumber. The text module runs without `intl` or `iconv`.

## First pipeline

```php
use Componenta\Caster\CasterProvider;

$provider = new CasterProvider();

$provider->provide('int')->cast('007'); // 7
$provider->provide('int')->cast(' 1e2 '); // 100
$provider->provide('bool')->cast(' TRUE '); // true
$provider->provide('trim|camel')->cast(' HTTP Server '); // 'httpServer'
$provider->provide('csv_int|unique')->cast('7, 0,7'); // [7, 0]
$provider->provide('decode:json|pluck:id|without_null|map:int')->cast('[{"id":"7"},{}]'); // [7]
$provider->provide('missing'); // null
```

`provide()` resolves a definition into a `CasterInterface`. It returns `null` if any step or the caster inside `map` is unknown. Check the result for definitions supplied at runtime. Use `|` to run steps left to right. `?` skips the entire remaining chain if the value at that point is `null`. `nullable` converts `''` and `'null'` to `null` and preserves `'0'`.

```php
$provider->provide('?decode:json|map:int')->cast(null); // null
$provider->provide('nullable|?int|bool')->cast(''); // null
$provider->provide('nullable|?int|bool')->cast('0'); // false
$provider->provide('map:?int')->cast(['n' => null, 'v' => '7']); // ['n' => null, 'v' => 7]
$provider->provide('map:clamp:10,20')->cast([5, 30]); // [10.0, 20.0]
```

## Value objects

Every caster in the `Value` module returns an existing instance of its target class unchanged. Use `?email` for a nullable address and `map:phone:US` for a collection. Text inputs must be strings. Numeric inputs are supported where specified below.

| Definition | Result class | Input |
|---|---|---|
| `email` | `Componenta\Stdlib\Email` | Email address. Preserves the local part and lowercases the domain. |
| `phone`, `phone:US` | `Componenta\Stdlib\Phone` | The region is a hint for national numbers. Defaults to RU. The Phone library parses international numbers independently and returns E.164. |
| `byte` | `Componenta\Stdlib\Byte` | Byte count or size with a unit. `1 MB` is 1,000,000 bytes. `1 MiB` is 1,048,576. |
| `byte:bits` | `Componenta\Stdlib\Byte` | A bit count supplied as a number or numeric string. The object holds bytes, including fractions. |
| `bit_rate` | `Componenta\Stdlib\BitRate` | A nonnegative number gives bits per second and sets `displayUnit` to `Mbps`. A labeled rate keeps its unit. `MBps` means megabytes per second and `Mbps` means megabits per second. String conversion scales automatically. |
| `uuid` | `Componenta\Identity\Uuid` | UUID string. |
| `ip_address`, `ip_network` | `Componenta\Stdlib\IpAddress`, `Componenta\Stdlib\IpNetwork` | IPv4 or IPv6 address, or a network in CIDR notation. |
| `duration` | `Componenta\Stdlib\Duration` | Integer seconds or an ISO 8601 duration. |
| `mime_type` | `Componenta\Mime\MimeType` | Concrete media type such as `application/json`. |

```php
(string) $provider->provide('email')->cast(' Alex@EXAMPLE.ORG '); // 'Alex@example.org'
(string) $provider->provide('phone:US')->cast('(415) 555-2671'); // '+14155552671'
$provider->provide('byte')->cast('1 MiB')->value; // 1048576
$provider->provide('byte:bits')->cast('1')->value; // 0.125
$provider->provide('bit_rate')->cast('1 Mbps')->toBits(); // 1000000
$provider->provide('bit_rate')->cast('1 MBps')->toBits(); // 8000000
$provider->provide('uuid')->cast('AC848F3B-0BF1-4AD0-92C7-8BA3DC4A50CF')->toString(); // 'ac848f3b-0bf1-4ad0-92c7-8ba3dc4a50cf'
(string) $provider->provide('ip_network')->cast('192.0.2.9/24'); // '192.0.2.0/24'
(string) $provider->provide('duration')->cast(61); // 'PT1M1S'
```

`enum:App\Status` creates a backed enum case from a matching scalar or keeps an existing case. Use `int|enum:App\Status` to read an integer-backed case from validated numeric text. `enum_value` extracts its original integer or string.

## Scalar and numeric conversions

Validate the raw input before casting when spelling, range or allowed values matter. For example, `int` converts both `'12abc'` and `'12'` to `12`. You cannot tell the original strings apart afterwards.

Use `int`, `float`, `bool` and `csv_int` without arguments. An extra argument makes `provide()` throw `InvalidArgumentException`, including inside `map` or a pipeline.

| Definition | Conversion |
|---|---|
| `int` | Uses PHP's `(int)` cast for strings and booleans. Strings without a numeric prefix give `0`. Floats are truncated toward zero. |
| `float` | Applies PHP's `(float)` cast to scalars, including numeric prefixes and exponents. |
| `bool` | Keeps booleans. Among integers only `0` is false. Strings `1`, `true`, `yes`, `on` give `true`. Strings `0`, `false`, `no`, `off` and the empty string give `false`. Case and surrounding whitespace are ignored. Other inputs raise `CasterException`. |
| `csv_int` | Splits a string on commas and casts each field to `(int)`. An empty string gives `[]`, an empty field gives `0`. For arrays it preserves keys, converts scalar items and turns `null` into `0`. |

When a float has no representable integer result (`NAN`, `INF` or overflow after truncation), `int` throws `CasterException`. The same applies to array items in `csv_int`. The exception's `value` holds the original number.

```php
$provider->provide('int')->cast('12abc'); // 12
$provider->provide('float')->cast('1.5kg'); // 1.5
$provider->provide('bool')->cast(' off '); // false
$provider->provide('csv_int')->cast('7,,abc,-2.5'); // [7, 0, 0, -2]
$provider->provide('default:Hello, world')->cast(null); // 'Hello, world'
$provider->provide('implode:, ')->cast(['a', 'b']); // 'a, b'
(new Componenta\Caster\Collection\CsvInt(';'))->cast('7;8'); // [7, 8]
```

- `string` accepts scalars and `Stringable`. Booleans become `'true'` or `'false'`. `default:guest` replaces `null` and `''`.
- `array` accepts arrays, JSON strings and objects. It uses `Componenta\Array\to_array` for `Arrayable`, iterators and public properties.
- Use `abs`, `round:2` or `clamp:10,20` for the absolute value, rounding or bounding a number. Precision must be an integer. Bounds must be finite and ordered.
- `abs` and `round` retain the precision of native integers and integer strings within the platform range. `round:-1` rounds to tens, with ties away from zero. For integer inputs the result is a `float` if exact, otherwise an `int`. An integer result outside the platform range raises `CasterException`. Fractional and exponential inputs use PHP floating-point arithmetic.

## Collections

| Definition | Behavior |
|---|---|
| `map:snake`, `map:clamp:10,20` | Apply one definition to each item, preserving keys. Plain `map` uses `string`. |
| `list`, `values` | Reindex arrays. `list` also wraps single values including `null`. `values` requires an array. |
| `without_null`, `without_empty` | Remove nulls. The second also removes empty strings. Both retain `0`, `'0'`, `false` and `[]`, reindex lists and preserve other keys. |
| `keys:id,name`, `except:password`, `pluck:id` | Keep or drop named top-level keys, or extract a field per row with `null` for a missing field. |
| `csv`, `csv_int`, `csv_contains:read` | `csv` splits on commas and trims fields. `csv_int` converts fields to integers. `csv_contains:read` checks for the exact string `read`. All three accept arrays. For quoted fields use `decode:csv`. |
| `explode:/`, `implode:/`, `unique` | Split without trimming, join or deduplicate. Default separator is a comma. `implode` and `unique` accept scalars, `null` and `Stringable` items. `unique` keeps the first item for each PHP string representation. |

## Text and case

Use `trim` for edge whitespace, `squish` to trim and collapse Unicode whitespace, `digits` to extract ASCII digits with leading zeros, and `strip_tags` to remove tags.

`hash:sha256` and `sha256` hash the input string and return a `Componenta\Stdlib\Hash` from `componenta/hasher`. Plain `hash` uses MD5. Choose an algorithm from `hash_algos()` and keep any comma in its name, including in `map:hash:tiger128,3`.

```php
$digest = $provider->provide('hash:sha256')->cast('abc');
$digest->algorithm; // 'sha256'
$digest->bytes; // hash('sha256', 'abc', true)
$provider->provide('sha256|string')->cast('abc'); // $digest->hex
```

Use `|string` for a lowercase hexadecimal string. The `|encode:json` step preserves both `algorithm` and `hex`.

The `Case` module requires valid UTF-8. Word splitting keeps combining marks with the preceding letter and handles acronyms. It does not normalize Unicode to NFC.

- `lower`, `upper`, `lower_first`, `upper_first`, `swap`, `title`, `sentence`
- `camel`, `pascal`, `snake`, `screaming_snake`, `kebab`, `train`, `dot`

## Dates and times

Use `date` for a string, `datetime` for a `DateTimeImmutable` object and `timestamp` for whole Unix seconds. All three casters share the same Clock 2 factory.

`date` defaults to `Y-m-d`. Its argument specifies the **output** format. It formats a `DateTimeInterface` directly and uses `datetime` internally to parse strings and numbers.

```php
$provider->provide('date')->cast('17.12.2026'); // '2026-12-17'
$provider->provide('date:d.m.Y')->cast('2026-12-17'); // '17.12.2026'
$provider->provide('date:rfc3339')->cast('29.02.2024'); // '2024-02-29T00:00:00+00:00'
$provider->provide('date')->cast(0); // '1970-01-01'
$provider->provide('timestamp')->cast('01.01.1970'); // 0
$provider->provide('map:?date')->cast(['1.2.2026', null]); // ['2026-02-01', null]
```

### Automatic parsing with datetime

| Input | Interpretation |
|---|---|
| `DateTimeInterface` | `fromInterface()` preserves the instant and microseconds. The input object is unchanged. |
| `int` | `fromTimestamp()` takes whole Unix seconds. |
| `float` | `fromMicroTimestamp()` retains fractional seconds at Clock's precision. |
| Numeric string | Unix seconds. Fractions are truncated toward zero, including scientific notation. Whole seconds are passed to Clock as `U` without conversion to `float`. |
| Other nonblank strings | `parse()` accepts Clock's date grammar, including `2024-02-29 09:30`, ISO timestamps with offsets and relative expressions. |

`datetime` returns an object in the factory's timezone, UTC by default. This can change the calendar day.

```php
$parsed = $provider->provide('datetime')->cast('2026-01-01T01:05:00.123456+02:00');
$parsed instanceof DateTimeImmutable; // true
$parsed->format('Y-m-d H:i:s.u P'); // '2025-12-31 23:05:00.123456 +00:00'
$provider->provide('date:H:i:s')->cast('2024-02-29'); // '00:00:00'
$provider->provide('date')->cast('2024-02-29 +1 day'); // '2024-03-01'
$provider->provide('date:s.u')->cast(1.5); // '01.500000'
$provider->provide('date:U')->cast('-12.9'); // '-12'
$provider->provide('date:U')->cast('20240229'); // '20240229'
```

### Specifying an input format

`datetime:format` specifies the **input** format. Use it when automatic parsing would give a different result. For example, Clock reads `03/04/2026` as March 4. Specify `d/m/Y` for April 3. Combine the two steps when you need both explicit input parsing and formatted output.

With an explicit format, `datetime` passes the string to `fromFormat()`. It prefixes the format with `!` so omitted fields start at `1970-01-01 00:00:00`. This lets you read `20240229` as a calendar date or `09:30` as a time on the day of the Unix epoch. Spaces, commas and colons in the format are preserved.

```php
$provider->provide('date:d.m.Y')->cast('03/04/2026'); // '04.03.2026'
$provider->provide('datetime:d/m/Y|date:d.m.Y')->cast('03/04/2026'); // '03.04.2026'
$provider->provide('datetime:Ymd|date')->cast('20240229'); // '2024-02-29'
$provider->provide('datetime:H:i|date:Y-m-d H:i:s')->cast('09:30'); // '1970-01-01 09:30:00'
```

Validate any required spelling before casting. For example, `datetime:d.m.Y` accepts both `1.2.2026` and `01.02.2026`.

### Timezones and errors

For a string with an offset, `date` first converts the instant to the factory's timezone. When given an object, `date` keeps the object's timezone. The `date:rfc3339` preset always outputs UTC.

Clock interprets local time in the factory's timezone. When local time repeats during a timezone transition, specify an offset to identify the exact instant. Automatic parsing of relative text such as `tomorrow` uses PHP's current time. Supply an absolute date for a repeatable result.

```php
$local = new CasterProvider(new Componenta\Clock\DateTimeFactory('Europe/Stockholm'));
$local->provide('date:H:i P')->cast('2026-01-01T12:00:00Z'); // '13:00 +01:00'
$local->provide('date:rfc3339')->cast('2026-01-01 12:00:00'); // '2026-01-01T11:00:00+00:00'

$input = '2026-01-01T01:05:00+02:00';
$instant = new DateTimeImmutable($input);
$provider->provide('date')->cast($input); // '2025-12-31'
$provider->provide('date')->cast($instant); // '2026-01-01'
$provider->provide('date:iso8601')->cast($instant); // '2026-01-01T01:05:00+02:00'
$provider->provide('date:rfc3339')->cast($instant); // '2025-12-31T23:05:00+00:00'
```

If Clock rejects a date such as `31.02.2026`, `CasterException::$value` keeps the original input and `getPrevious()` returns the Clock exception. Automatic parsing rejects blank strings. Use the `?` prefix for `null`. Empty `datetime:` and `date:` formats raise `InvalidArgumentException` at lookup.

```php
$provider->provide('?date:rfc3339')->cast(null); // null
$provider->provide('nullable|?date')->cast(''); // null
$provider->provide('nullable|?datetime')->cast(''); // null
```

### Formatting and Unix seconds

- `date` supports PHP formats such as `date:d.m.Y` and two presets. `date:iso8601` retains the resulting object's timezone. `date:rfc3339` requires a four-digit year after conversion to UTC. Both presets include seconds and omit fractions.
- `timestamp` uses the same conversion as `datetime` and returns Unix seconds within the platform's `int` range. Native integers pass through unchanged.

### Date lists and ranges

Use `dates` in a request mapping for a comma-separated list or a range. Supply both bounds with `start:end` or one with `from:start` or `to:end`. The input format defaults to `d.m.Y`. Each item goes through the same factory as `datetime:format`. Results are `Y-m-d` dates in the factory's timezone, so an input offset can change the day. Unparseable items and bounds are dropped independently. An empty string yields `[]`. Arrays pass through unchanged.

```php
$provider->provide('dates')->cast('29.02.2024,31.02.2024'); // ['dates' => ['2024-02-29']]
$provider->provide('dates')->cast('from:29.2.2024'); // ['from' => '2024-02-29']
$provider->provide('dates:Y-m-d')->cast('2026-01-01:2026-01-31'); // ['from' => '2026-01-01', 'to' => '2026-01-31']
$provider->provide('dates:Y-m-dO')->cast('2024-02-29+00:15:2024-03-01-03:00'); // ['from' => '2024-02-28', 'to' => '2024-03-01']
```

## Encoding and decoding

Each format has both `encode:` and `decode:` operations. Pass strings to the decoders. `decode:json` also accepts an already parsed array unchanged.

```php
$provider->provide('encode:json')->cast(['n' => 1.0]); // '{"n":1.0}'
$provider->provide('decode:csv')->cast('a,"b,c"'); // ['a', 'b,c']
$provider->provide('decode:form_url')->cast('a+b'); // 'a b'
$provider->provide('decode:raw_url')->cast('a+b'); // 'a+b'
$provider->provide('decode:form_url')->cast('20%+off'); // '20% off'
$provider->provide('decode:base64url')->cast('Zg=='); // 'f'
$provider->provide('encode:csv')->cast(['name' => 'Jo', 'count' => 3]); // '"Jo","3"'
$provider->provide('encode:query_string')->cast(['q' => ['a b', '+']]); // 'q[0]=a%20b&q[1]=%2B'
$provider->provide('decode:query_string')->cast('q[]=a+b&q[]=%2B'); // ['q' => ['a b', '+']]
$provider->provide('encode:base64url|decode:base64url')->cast("\x00\xFF"); // "\x00\xFF"
```

| Format | Contract |
|---|---|
| `json` | Decodes objects as associative arrays and oversized integers as strings. Preserves scalar results. Encoding retains Unicode characters, slashes and float fractions. |
| `base32`, `base64`, `base64url`, `hex` | Base32 encodes uppercase with padding and decodes either case with optional padding. Base64 and Base64URL use PHP's strict decoder. Base64URL emits unpadded text and accepts padding on input. Hex converts pairs of hexadecimal digits. |
| `form_url`, `raw_url` | Spaces encode as `+` in forms and `%20` in raw URLs. Only form decoding converts `+` to a space. Unrecognized percent sequences remain literal. |
| `html`, `html_entities`, `quoted_printable` | HTML5 special characters and entities require UTF-8. Quoted-printable uses PHP's native conversion, including soft line breaks. |
| `csv` | Encoding quotes row values in iteration order and doubles embedded quotes. Decoding uses `str_getcsv()` for one row, including its handling of whitespace and unfinished quotes. An empty string decodes to `[]`. |
| `query_string` | `array_query()` converts scalar values and `null` to PHP strings. Use nonempty nested arrays to depth 64 and bracket notation such as `q[]` for repeated values. Ambiguous keys, overwrites and truncation by PHP input limits cause an exception. |

Use `%00` for a NUL byte inside a query value. A literal NUL would truncate the query in PHP. A single whitespace byte in a nested key such as `q[+]` would turn into a numeric index. Both cases raise `CasterException`. Keys such as `q[first%20name]` keep their internal spaces. The decoder uses PHP's `arg_separator.input` setting.

## Registration and errors

`Componenta\Caster\ConfigProvider` binds `CasterProviderInterface` to a factory for `CasterProvider`. `componenta/composer-plugin` discovers the provider via `extra.componenta.config-providers`. The provider uses Config 4.1 and Clock 2.1. DI accepts definitions in `#[Cast('email')]` and `#[QueryParam(cast: 'csv_int')]`.

The registry owns the name. A caster only implements `CasterInterface::cast(mixed $value): mixed`. Use `registerClass()` for a class with no required constructor arguments.

```php
$provider->registerClass('slug', Componenta\Caster\Case\Kebab::class);
$provider->provide('slug')->cast('HTTP Server'); // 'http-server'

$provider->registerGroup('label', [
    'short' => Componenta\Caster\Case\Snake::class,
    'join' => static fn(array $args) => new Componenta\Caster\Collection\Implode($args[0] ?? '-'),
]);
$provider->provide('map:label:short')->cast(['HTTPServer']); // ['http_server']
$provider->provide('label:join:/')->cast(['api', 'users']); // 'api/users'
$provider->provide('label:unknown'); // null
```

- `register()` passes a list of trimmed comma-separated arguments. `registerRaw()` passes the unmodified argument string or `null`, plus the provider. This preserves the nested definition in `map:clamp:10,20`.
- `default`, `explode`, `implode` and `csv_contains` take a single literal argument. Commas and spaces after the colon are part of it, including a space immediately before `|`. For `date`, `datetime` and `dates`, a NUL byte in the format raises `InvalidArgumentException` at lookup.
- Exact registrations win. `registerGroup()` reserves the operation after the prefix. Use a class for a parameterless operation or a closure for parsed arguments. A bare prefix remains independent. Unknown operations return `null`.
- Replacing a factory invalidates its cached result and dependent lookups. Objects already returned keep their behavior. The registry does not cache arbitrary argument strings. Circular resolution raises `LogicException`.
- Invalid configuration such as an argument to a parameterless caster or the empty `datetime:` format raises `InvalidArgumentException` during lookup. Catch `Componenta\Caster\CasterExceptionInterface` for rejected values. Inspect `value` for the rejected input or item and `getPrevious()` for the cause.

## Source and tests

The nine namespaces under [src](src) each have a `Module` that registers factories. When constructing `Collection\CsvInt` directly, you can pass a separator to its constructor. Run `composer test` after `composer install`.
