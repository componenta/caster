<?php

declare(strict_types=1);

namespace Componenta\Caster\Temporal;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Temporal\Internal\DatesParser;
use Componenta\Clock\DateTimeFactory;
use Componenta\Clock\DateTimeFactoryInterface;

/** Accept a prepared selection, a list of dates, or an open or closed range. */
final class Dates implements CasterInterface
{
    private readonly DatesParser $parser;

    public function __construct(
        string $format = 'd.m.Y',
        DateTimeFactoryInterface $factory = new DateTimeFactory('UTC'),
    ) {
        $this->parser = new DatesParser($format, $factory);
    }

    /** @return array<array-key, mixed> */
    public function cast(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value)) {
            throw new CasterException($value, 'Expected a date selection.');
        }

        return $this->parser->parse($value);
    }
}
