<?php

declare(strict_types=1);

namespace Componenta\Caster\Decode;

use Componenta\Caster\CasterProvider;

/** @internal */
final class Module
{
    public static function register(CasterProvider $registry): void
    {
        $registry->registerGroup('decode', [
            'base32' => Base32::class,
            'base64' => Base64::class,
            'base64url' => Base64Url::class,
            'csv' => Csv::class,
            'form_url' => FormUrl::class,
            'hex' => Hex::class,
            'html' => Html::class,
            'html_entities' => HtmlEntities::class,
            'json' => Json::class,
            'query_string' => QueryString::class,
            'quoted_printable' => QuotedPrintable::class,
            'raw_url' => RawUrl::class,
        ]);
    }
}
