# Componenta Caster

[English](README.md)

Получите кастер по имени, примените его к значению или соберите цепочку преобразований. Одни и те же имена работают в атрибутах Componenta DI и в правилах `DataFetcher` из Cycle.

```bash
composer require componenta/caster
```

Нужны PHP 8.5+ и расширения `mbstring` и `filter`. Composer установит библиотеки значений Componenta и libphonenumber. Для работы с текстом не требуются `intl` и `iconv`.

## Первая цепочка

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

`provide()` возвращает реализацию `CasterInterface`. Если неизвестен хотя бы один шаг или кастер внутри `map`, результатом будет `null`. Проверяйте его для имён из конфигурации. Шаги через `|` выполняются слева направо. Если на входе шага с `?` уже есть `null`, вся оставшаяся цепочка пропускается. `nullable` превращает `''` и `'null'` в `null` и сохраняет `'0'`.

```php
$provider->provide('?decode:json|map:int')->cast(null); // null
$provider->provide('nullable|?int|bool')->cast(''); // null
$provider->provide('nullable|?int|bool')->cast('0'); // false
$provider->provide('map:?int')->cast(['n' => null, 'v' => '7']); // ['n' => null, 'v' => 7]
$provider->provide('map:clamp:10,20')->cast([5, 30]); // [10.0, 20.0]
```

## Объекты значений

Каждый кастер модуля `Value` возвращает готовый объект своего типа без копирования. Для необязательного адреса используйте `?email`, для набора номеров — `map:phone:US`. Текст передавайте строкой. Поддержка чисел указана в таблице.

| Имя | Тип результата | Входные данные |
|---|---|---|
| `email` | `Componenta\Stdlib\Email` | Адрес почты. Сохраняет регистр локальной части и приводит домен к нижнему регистру. |
| `phone`, `phone:US` | `Componenta\Stdlib\Phone` | Регион служит подсказкой для местного номера, по умолчанию RU. Библиотека Phone разбирает международный номер независимо от региона и возвращает E.164. |
| `byte` | `Componenta\Stdlib\Byte` | Число байтов или размер с единицей. В `1 MB` 1 000 000 байтов, в `1 MiB` 1 048 576. |
| `byte:bits` | `Componenta\Stdlib\Byte` | Число битов в виде числа или числовой строки. Объект хранит размер в байтах, включая дробную часть. |
| `bit_rate` | `Componenta\Stdlib\BitRate` | Число задаёт неотрицательную скорость в битах в секунду. Для числа `displayUnit` равен `Mbps`, для строки сохраняется указанная единица. `MBps` означает мегабайты в секунду, `Mbps` — мегабиты в секунду. При выводе масштаб подбирается автоматически. |
| `uuid` | `Componenta\Identity\Uuid` | Строка UUID. |
| `ip_address`, `ip_network` | `Componenta\Stdlib\IpAddress`, `Componenta\Stdlib\IpNetwork` | Адрес IPv4 или IPv6 либо сеть в записи CIDR. |
| `duration` | `Componenta\Stdlib\Duration` | Целое число секунд или длительность в формате ISO 8601. |
| `mime_type` | `Componenta\Mime\MimeType` | Конкретный тип содержимого, например `application/json`. |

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

`enum:App\Status` находит элемент перечисления по базовому значению того же типа или сохраняет готовый элемент. Для проверенной строки с числом и перечисления с базовым типом `int` используйте `int|enum:App\Status`. `enum_value` извлекает исходное число или строку.

## Скалярные и числовые преобразования

Если важны формат, диапазон или допустимые значения, проверяйте исходные данные в валидаторе до приведения типа. Например, `int` преобразует и `'12abc'`, и `'12'` в `12`. После этого отличить исходные строки уже нельзя.

`int`, `float`, `bool` и `csv_int` вызываются без аргументов. Лишний аргумент вызывает `InvalidArgumentException` при вызове `provide()`, в том числе внутри `map` или цепочки.

| Имя | Преобразование |
|---|---|
| `int` | Приводит строки и логические значения к `(int)` по правилам PHP. Строка без числового префикса даёт `0`. У `float` отбрасывает дробную часть. |
| `float` | Приводит скалярное значение к `(float)` по правилам PHP. Учитывает числовой префикс и экспоненту. |
| `bool` | Сохраняет логические значения. Из целых только `0` даёт `false`. Строки `1`, `true`, `yes`, `on` дают `true`, а `0`, `false`, `no`, `off` и пустая строка дают `false`. Регистр и внешние пробелы не важны. Для остальных значений возникает `CasterException`. |
| `csv_int` | Разбивает строку по запятым и приводит каждое поле к `(int)`. Пустая строка даёт `[]`, пустое поле даёт `0`. В массиве сохраняет ключи, преобразует скалярные элементы и заменяет `null` на `0`. |

Для `float` без представимого целого результата (`NAN`, `INF` или переполнение после отбрасывания дробной части) `int` выбрасывает `CasterException`. То же правило действует для элементов массива в `csv_int`. Исходное число доступно в `value`.

```php
$provider->provide('int')->cast('12abc'); // 12
$provider->provide('float')->cast('1.5kg'); // 1.5
$provider->provide('bool')->cast(' off '); // false
$provider->provide('csv_int')->cast('7,,abc,-2.5'); // [7, 0, 0, -2]
$provider->provide('default:Hello, world')->cast(null); // 'Hello, world'
$provider->provide('implode:, ')->cast(['a', 'b']); // 'a, b'
(new Componenta\Caster\Collection\CsvInt(';'))->cast('7;8'); // [7, 8]
```

- `string` принимает скалярные значения и `Stringable`. Логические значения превращаются в `'true'` и `'false'`. `default:guest` заменяет `null` и `''`.
- `array` принимает массивы, строки JSON и объекты. Для `Arrayable`, итераторов и открытых свойств используется `Componenta\Array\to_array`.
- `abs` вычисляет модуль, `round:2` округляет, `clamp:10,20` ограничивает число диапазоном. Точность округления должна быть целой, границы — конечными и упорядоченными.
- `abs` и `round` сохраняют точность целых чисел и строк с целыми в диапазоне платформы. `round:-1` округляет до десятков, середину округляет от нуля. Для целого входа `round` возвращает `float`, если тот точно представляет результат, иначе `int`. Выход за диапазон целых платформы вызывает `CasterException`. Для дробей и экспоненциальной записи действует арифметика PHP с плавающей точкой.

## Коллекции

| Имя | Действие |
|---|---|
| `map:snake`, `map:clamp:10,20` | Применяет одно определение к каждому элементу с сохранением ключей. Для `map` без аргументов используется `string`. |
| `list`, `values` | Перенумеровывают массивы. `list` также оборачивает одиночное значение, включая `null`. Для `values` нужен массив. |
| `without_null`, `without_empty` | Удаляют `null`. Второй также удаляет пустые строки. Оба сохраняют `0`, `'0'`, `false` и `[]`, перенумеровывают списки и сохраняют остальные ключи. |
| `keys:id,name`, `except:password`, `pluck:id` | Оставляют или исключают заданные ключи верхнего уровня либо извлекают поле каждой строки, подставляя `null` при его отсутствии. |
| `csv`, `csv_int`, `csv_contains:read` | `csv` разделяет строку по запятым и убирает пробелы вокруг полей. `csv_int` приводит поля к целым. `csv_contains:read` ищет точное совпадение со строкой `read`. Все три принимают массивы. Для полей в кавычках используйте `decode:csv`. |
| `explode:/`, `implode:/`, `unique` | Разбивают без обрезки пробелов, соединяют или удаляют повторы. Разделитель по умолчанию — запятая. `implode` и `unique` принимают скаляры, `null` и `Stringable`. `unique` сохраняет первое значение для каждого строкового представления PHP. |

## Текст и регистр

`trim` удаляет внешние пробелы, `squish` также сводит серии пробельных символов Unicode к одному пробелу, `digits` извлекает цифры ASCII с ведущими нулями, `strip_tags` удаляет теги.

`hash:sha256` и `sha256` вычисляют хэш входной строки и возвращают объект `Componenta\Stdlib\Hash` из `componenta/hasher`. Без параметров `hash` использует MD5. Выберите алгоритм из `hash_algos()` и передайте его имя целиком, включая запятую в выражениях вроде `map:hash:tiger128,3`.

```php
$digest = $provider->provide('hash:sha256')->cast('abc');
$digest->algorithm; // 'sha256'
$digest->bytes; // hash('sha256', 'abc', true)
$provider->provide('sha256|string')->cast('abc'); // $digest->hex
```

Для шестнадцатеричной строки в нижнем регистре добавьте `|string`. Шаг `|encode:json` сохраняет оба поля `algorithm` и `hex`.

Модуль `Case` требует корректный UTF-8. При разбиении слов комбинируемые знаки остаются при букве, учитываются границы аббревиатур. Нормализация Unicode в NFC не выполняется.

- `lower`, `upper`, `lower_first`, `upper_first`, `swap`, `title`, `sentence`
- `camel`, `pascal`, `snake`, `screaming_snake`, `kebab`, `train`, `dot`

## Дата и время

Используйте `date` для строки, `datetime` для объекта `DateTimeImmutable` и `timestamp` для целого числа секунд Unix. Все три кастера используют одну фабрику Clock 2.

`date` по умолчанию выдаёт `Y-m-d`. Аргумент `date` задаёт формат **вывода**. Готовый `DateTimeInterface` форматируется напрямую. Строки и числа сначала разбираются через `datetime` внутри самого кастера.

```php
$provider->provide('date')->cast('17.12.2026'); // '2026-12-17'
$provider->provide('date:d.m.Y')->cast('2026-12-17'); // '17.12.2026'
$provider->provide('date:rfc3339')->cast('29.02.2024'); // '2024-02-29T00:00:00+00:00'
$provider->provide('date')->cast(0); // '1970-01-01'
$provider->provide('timestamp')->cast('01.01.1970'); // 0
$provider->provide('map:?date')->cast(['1.2.2026', null]); // ['2026-02-01', null]
```

### Автоматический разбор через datetime

| Вход | Как он разбирается |
|---|---|
| `DateTimeInterface` | `fromInterface()` сохраняет момент и микросекунды. Исходный объект не меняется. |
| `int` | `fromTimestamp()` принимает целые секунды Unix. |
| `float` | `fromMicroTimestamp()` сохраняет долю секунды с точностью Clock. |
| Числовая строка | Секунды Unix. Дробная часть отбрасывается к нулю, в том числе в экспоненциальной записи. Целая часть передаётся в Clock в формате `U` без преобразования в `float`. |
| Остальные непустые строки | `parse()` разбирает текст по правилам Clock, включая `2024-02-29 09:30`, ISO со смещением и относительные выражения. |

`datetime` возвращает объект в часовом поясе фабрики, по умолчанию UTC. При этом может измениться календарный день.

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

### Как задать формат ввода

`datetime:формат` задаёт формат **ввода**. Укажите его, если Clock может прочитать строку иначе. Например, `03/04/2026` автоматически разбирается как 4 марта. Для 3 апреля задайте `d/m/Y`. Только в таких случаях для получения строки нужны два шага.

При явном формате `datetime` передаёт строку в `fromFormat()`. Кастер добавляет `!` в начало формата, чтобы для пропущенных полей использовать `1970-01-01 00:00:00`. Это позволяет прочитать `20240229` как календарную дату и `09:30` как время в день начала эпохи Unix. Пробелы, запятые и двоеточия внутри формата сохраняются.

```php
$provider->provide('date:d.m.Y')->cast('03/04/2026'); // '04.03.2026'
$provider->provide('datetime:d/m/Y|date:d.m.Y')->cast('03/04/2026'); // '03.04.2026'
$provider->provide('datetime:Ymd|date')->cast('20240229'); // '2024-02-29'
$provider->provide('datetime:H:i|date:Y-m-d H:i:s')->cast('09:30'); // '1970-01-01 09:30:00'
```

Требования к точной записи проверяйте до приведения типа. Например, `datetime:d.m.Y` разбирает и `1.2.2026`, и `01.02.2026`.

### Часовой пояс и ошибки

Для строки со смещением `date` сначала переводит момент в часовой пояс фабрики. Если передать готовый объект, `date` сохраняет его собственный пояс. Формат `date:rfc3339` всегда выводит время в UTC.

Clock интерпретирует местное время в поясе фабрики. Если одно и то же время повторяется при переводе часов, укажите смещение для выбора точного момента. Автоматический разбор относительных строк вроде `tomorrow` опирается на текущее время PHP. Для повторяемого результата передавайте абсолютную дату.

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

Если Clock отклоняет дату вроде `31.02.2026`, в `CasterException::$value` сохраняется исходное значение, а в `getPrevious()` — исключение Clock. Пустая или пробельная строка при автоматическом разборе вызывает ошибку. Для `null` используйте префикс `?`. Пустые форматы `datetime:` и `date:` вызывают `InvalidArgumentException` при получении кастера.

```php
$provider->provide('?date:rfc3339')->cast(null); // null
$provider->provide('nullable|?date')->cast(''); // null
$provider->provide('nullable|?datetime')->cast(''); // null
```

### Форматирование и секунды Unix

- `date` поддерживает форматы PHP, например `date:d.m.Y`, и два готовых формата. `date:iso8601` сохраняет часовой пояс полученного объекта. `date:rfc3339` требует четырёхзначного года после перевода в UTC. Оба формата выводят время с точностью до секунды.
- `timestamp` преобразует значение через тот же разбор, что и `datetime`, и возвращает секунды Unix в диапазоне `int` платформы. Целое число передаётся без изменений.

### Списки и диапазоны дат

В правилах разбора запроса используйте `dates` для списка через запятую или диапазона. Обе границы задаются как `начало:конец`, одна — как `from:начало` или `to:конец`. Формат ввода по умолчанию `d.m.Y`. Каждый элемент преобразуется через ту же фабрику, что и `datetime:формат`. Результат содержит календарные даты `Y-m-d` в часовом поясе фабрики. Если смещение задано во входной строке, календарный день может измениться. Неразобранные элементы и границы пропускаются независимо, пустая строка даёт `[]`. Готовые массивы передаются без изменений.

```php
$provider->provide('dates')->cast('29.02.2024,31.02.2024'); // ['dates' => ['2024-02-29']]
$provider->provide('dates')->cast('from:29.2.2024'); // ['from' => '2024-02-29']
$provider->provide('dates:Y-m-d')->cast('2026-01-01:2026-01-31'); // ['from' => '2026-01-01', 'to' => '2026-01-31']
$provider->provide('dates:Y-m-dO')->cast('2024-02-29+00:15:2024-03-01-03:00'); // ['from' => '2024-02-28', 'to' => '2024-03-01']
```

## Кодирование и декодирование

Для каждого формата есть операции `encode:` и `decode:`. Декодерам передавайте строки. `decode:json` также принимает готовый массив и возвращает его без изменений.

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

| Формат | Правила |
|---|---|
| `json` | Объекты становятся ассоциативными массивами, слишком большие целые — строками. Скалярные результаты сохраняются. Кодировщик сохраняет символы Unicode, косые черты и дробную часть чисел вроде `1.0`. |
| `base32`, `base64`, `base64url`, `hex` | Base32 выдаёт заглавные буквы с дополнением и читает оба регистра с дополнением или без него. Base64 и Base64URL используют строгий декодер PHP. Base64URL пишет без дополнения и принимает его на входе. Hex преобразует пары шестнадцатеричных цифр. |
| `form_url`, `raw_url` | Пробел кодируется как `+` в форме и как `%20` в обычном URL. Только декодер формы превращает `+` в пробел. Нераспознанные последовательности с `%` остаются в тексте. |
| `html`, `html_entities`, `quoted_printable` | Спецсимволы и сущности HTML5 требуют UTF-8. Quoted-printable обрабатывается функциями PHP, включая мягкие переносы строк. |
| `csv` | Кодировщик заключает значения строки в кавычки в порядке обхода и удваивает вложенные кавычки. Разбор одной записи выполняет `str_getcsv()` по правилам PHP, включая пробелы и незакрытые кавычки. Пустая строка даёт `[]`. |
| `query_string` | `array_query()` переводит скаляры и `null` в строки по правилам PHP. Допустимы непустые вложенные массивы глубиной до 64 уровней. Для повторов используйте скобки, например `q[]`. Неоднозначные ключи, перезапись полей и усечение из-за лимитов PHP вызывают исключение. |

В значении параметра передавайте нулевой байт как `%00`. На буквальном NUL PHP обрезает строку, а одиночный пробельный символ во вложенном ключе вроде `q[+]` заменяет числовым индексом. Оба случая вызывают `CasterException`. В ключах вида `q[first%20name]` пробелы внутри имени сохраняются. Декодер учитывает настройку PHP `arg_separator.input`.

## Регистрация и ошибки

`Componenta\Caster\ConfigProvider` регистрирует фабрику `CasterProvider` для `CasterProviderInterface`. `componenta/composer-plugin` подключает провайдер через `extra.componenta.config-providers`. Провайдер использует Config 4.1 и Clock 2.1. В DI можно использовать `#[Cast('email')]` и `#[QueryParam(cast: 'csv_int')]`.

Имя задаётся при регистрации. Кастеру достаточно реализовать `CasterInterface::cast(mixed $value): mixed`. Для класса без обязательных параметров конструктора используйте `registerClass()`.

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

- `register()` передаёт список аргументов через запятую, обрезая внешние пробелы. `registerRaw()` передаёт исходный хвост строки либо `null` и сам провайдер. Так сохраняется вложенное определение в `map:clamp:10,20`.
- `default`, `explode`, `implode` и `csv_contains` принимают один текстовый аргумент. Запятые и пробелы после двоеточия входят в него, в том числе пробел перед `|`. Нулевой байт в формате `date`, `datetime` и `dates` вызывает `InvalidArgumentException` при получении кастера.
- Сначала проверяется точное имя. `registerGroup()` резервирует имя операции после префикса. Для операции без параметров передайте класс, для разбора аргументов — замыкание. Сам префикс остаётся независимым именем. Неизвестная операция возвращает `null`.
- Замена фабрики сбрасывает её результат и зависимые записи при последующих обращениях. Уже выданные объекты сохраняют поведение. Реестр не кеширует произвольные строки параметров. Циклический вызов приводит к `LogicException`.
- При неверной настройке, например лишнем аргументе у кастера без параметров или пустом формате `datetime:`, `provide()` выбрасывает `InvalidArgumentException`. Для ошибок входных значений перехватывайте `Componenta\Caster\CasterExceptionInterface`. В `value` хранится отклонённое значение или элемент. Причину можно получить через `getPrevious()`.

## Код и тесты

В каждом из девяти пространств имён в [src](src) есть `Module` с регистрацией фабрик. При прямом создании `Collection\CsvInt` можно задать разделитель в конструкторе. После `composer install` запустите `composer test`.
