<?php

declare(strict_types=1);

namespace Componenta\Caster\Temporal;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** Format objects in their own timezone and parse other inputs through Clock. */
final class Date implements CasterInterface
{
    public function __construct(
        private readonly string $format = 'Y-m-d',
        private readonly DateTime $parser = new DateTime(),
    ) {
        if (trim($format) === '' || str_contains($format, "\0")) {
            throw new \InvalidArgumentException('A non-empty date format without NUL is required.');
        }
    }

    public function cast(mixed $value): string
    {
        $date = $value instanceof DateTimeInterface ? $value : $this->parser->cast($value);

        if ($this->format === 'rfc3339') {
            $utc = DateTimeImmutable::createFromInterface($date)->setTimezone(new DateTimeZone('UTC'));
            // Check the year after conversion. Offsets can cross into year 10000.
            if (strlen($utc->format('Y')) !== 4) {
                throw new CasterException($value, 'RFC 3339 requires a four-digit UTC year.');
            }

            return $utc->format(DateTimeInterface::RFC3339);
        }

        return $date->format($this->format === 'iso8601' ? DateTimeInterface::ATOM : $this->format);
    }
}
