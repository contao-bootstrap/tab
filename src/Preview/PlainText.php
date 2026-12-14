<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview;

use Contao\StringUtil;

use function is_string;

/**
 * Contao stores text input encoded (e.g. "(" as "&#40;"). The backend templates escape their output, so values have
 * to be decoded before, otherwise the entities are shown.
 */
final class PlainText
{
    public static function fromInputEncoded(string $value): string
    {
        $decoded = StringUtil::decodeEntities($value);

        return is_string($decoded) ? $decoded : $value;
    }
}
