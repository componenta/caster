<?php

declare(strict_types=1);

namespace Componenta\Caster\Temporal;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Clock\DateTimeFactory;
use Componenta\Clock\DateTimeFactoryInterface;
use Componenta\Clock\Exception\DateTimeParseException;
use DateTimeImmutable;
use DateTimeInterface;

/** Convert the input through Clock in the factory's timezone. */
final class DateTime implements CasterInterface
{
    public function __construct(
        private readonly ?string $format = null,
        private readonly DateTimeFactoryInterface $factory = new DateTimeFactory('UTC'),
    ) {
        if ($format !== null && (trim($format) === '' || str_contains($format, "\0"))) {
            throw new \InvalidArgumentException('A non-empty date format without NUL is required.');
        }
    }

    public function cast(mixed $value): DateTimeImmutable
    {
        try {
            if ($this->format !== null) {
                if (!is_string($value)) {
                    throw new CasterException($value, 'Expected a formatted date string.');
                }

                // Reset unspecified fields to the epoch instead of using the current time.
                return $this->factory->fromFormat('!' . $this->format, $value);
            }

            return match (true) {
                $value instanceof DateTimeInterface => $this->factory->fromInterface($value),
                is_int($value) => $this->factory->fromTimestamp($value),
                is_float($value) => $this->factory->fromMicroTimestamp($value),
                is_string($value) && is_numeric($value) => $this->unixSeconds($value),
                // An absent date must not become the current time.
                is_string($value) && trim($value) !== '' => $this->factory->parse($value),
                default => throw new CasterException($value, 'Expected a date or Unix timestamp.'),
            };
        } catch (DateTimeParseException|\DateRangeError $error) {
            throw new CasterException($value, previous: $error);
        }
    }

    private function unixSeconds(string $input): DateTimeImmutable
    {
        // is_numeric() has checked the syntax. Move the decimal point as text:
        // floats can round a fraction up, and native integers are too narrow on x86.
        $number = trim($input, " \t\r\n\v\f");
        [$base, $exponent] = explode('e', strtolower(ltrim($number, '+-')), 2) + [1 => '0'];
        $digits = str_replace('.', '', $base);
        $leadingZeros = strspn($digits, '0');
        $width = strcspn($base, '.') - $leadingZeros + (int) $exponent;

        if ($width <= 0 || $leadingZeros === strlen($digits)) {
            return $this->factory->fromFormat('U', '0');
        }

        // Clock checks the signed 64-bit bounds. Limit padding before expanding an exponent.
        if ($width > 19) {
            throw new DateTimeParseException($input, 'U');
        }
        $whole = str_pad(substr($digits, $leadingZeros, (int) $width), (int) $width, '0');
        return $this->factory->fromFormat('U', $number[0] === '-' ? '-' . $whole : $whole);
    }
}
