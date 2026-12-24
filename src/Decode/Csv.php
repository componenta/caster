<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringInput;

final class Csv implements CasterInterface
{
    /** @return list<string> */
    public function cast(mixed $value): array
    {
        $text = StringInput::require($value);
        if ($text === '') {
            return [];
        }

        $fields = str_getcsv($text, ',', '"', '');
        if (in_array(null, $fields, true)) {
            throw new CasterException($value);
        }

        return $fields;
    }
}
