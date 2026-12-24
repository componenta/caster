<?php

declare(strict_types=1);

namespace Componenta\Caster\Encode;

use Componenta\Caster\CasterException;
use Componenta\Caster\CasterInterface;
use Componenta\Caster\Internal\StringValue;

final class Csv implements CasterInterface
{
    public function cast(mixed $value): string
    {
        if (!is_array($value)) {
            throw new CasterException($value);
        }

        $fields = [];
        foreach ($value as $item) {
            $text = StringValue::from($item);
            $fields[] = '"' . str_replace('"', '""', $text) . '"';
        }

        return implode(',', $fields);
    }
}
