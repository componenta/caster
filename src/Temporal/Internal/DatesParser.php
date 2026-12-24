<?php

declare(strict_types=1);

namespace Componenta\Caster\Temporal\Internal;

use Componenta\Caster\CasterException;
use Componenta\Caster\Temporal\DateTime;
use Componenta\Clock\DateTimeFactoryInterface;

/** @internal Split selection syntax here and delegate individual calendar values to Clock. */
final readonly class DatesParser
{
    private DateTime $dateTime;
    private int $listWidth;
    private int $maxListWidth;
    private int $rangeWidth;

    public function __construct(string $format, DateTimeFactoryInterface $factory)
    {
        $this->dateTime = new DateTime($format, $factory);
        // Bound the search by the format. Clock decides which candidates are dates.
        // Both # and ? can consume a comma or a colon. An offset can include seconds.
        $flexible = substr_count($format, '#') + substr_count($format, '?');
        $zones = preg_match_all('/[eOTpP]/', $format);
        $this->listWidth = 1 + substr_count($format, ',');
        $this->maxListWidth = $this->listWidth + $flexible;
        $this->rangeWidth = 1 + substr_count($format, ':') + $flexible + 2 * $zones;
    }

    /** @return array{dates: list<string>}|array{from?: string, to?: string} */
    public function parse(string $selection): array
    {
        if (str_starts_with($selection, 'from:')) {
            return $this->range(substr($selection, 5), '');
        }
        if (str_starts_with($selection, 'to:')) {
            return $this->range('', substr($selection, 3));
        }

        $colons = substr_count($selection, ':');
        $hasComma = str_contains($selection, ',');
        if ($this->rangeWidth === 1 && !$hasComma && $colons === 1) {
            return $this->range(...explode(':', $selection, 2));
        }

        if ($hasComma || $colons < $this->rangeWidth) {
            $dates = $this->dates($selection);
            if ($dates !== []) {
                return ['dates' => $dates];
            }
        }
        if ($colons === 0) {
            return [];
        }

        // Each candidate boundary must account for the entire input. A complete
        // left date fixes the split, even if the remaining bound is malformed.
        $parts = explode(':', $selection);
        $limit = min($this->rangeWidth, $colons);
        // Prefer a complete offset to a shorter prefix that Clock also accepts.
        for ($i = $limit; $i >= 1; --$i) {
            $from = $this->date(implode(':', array_slice($parts, 0, $i)));
            if ($from !== null) {
                $to = $this->date(implode(':', array_slice($parts, $i)));
                return array_filter(['from' => $from, 'to' => $to]);
            }
        }

        for ($i = $limit; $i >= 1; --$i) {
            $to = $this->date(implode(':', array_slice($parts, -$i)));
            if ($to !== null) {
                return ['to' => $to];
            }
        }

        return [];
    }

    /** @return list<string> */
    private function dates(string $selection): array
    {
        $parts = explode(',', $selection);
        $dates = [];
        for ($i = 0, $count = count($parts); $i + $this->listWidth <= $count;) {
            $limit = min($this->maxListWidth, $count - $i);
            for ($width = $this->listWidth; $width <= $limit; ++$width) {
                $candidate = $width === 1 ? $parts[$i] : implode(',', array_slice($parts, $i, $width));
                $date = $this->date($candidate);
                if ($date !== null) {
                    $dates[] = $date;
                    $i += $width;
                    continue 2;
                }
            }
            ++$i;
        }

        return $dates;
    }

    /** @return array{from?: string, to?: string} */
    private function range(string $from, string $to): array
    {
        return array_filter(['from' => $this->date($from), 'to' => $this->date($to)]);
    }

    private function date(string $value): ?string
    {
        $value = trim($value, " \t\r\n\v\f");
        if ($value === '') {
            return null;
        }

        try {
            return $this->dateTime->cast($value)->format('Y-m-d');
        } catch (CasterException) {
            return null;
        }
    }
}
