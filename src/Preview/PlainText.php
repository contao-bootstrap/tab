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
    /**
     * StringUtil::decodeEntities() returns a string in Contao 5.3.0 only, later a string or an array.
     *
     * @psalm-suppress RedundantConditionGivenDocblockType
     * @psalm-suppress DocblockTypeContradiction
     */
    public static function fromInputEncoded(string $value): string
    {
        $decoded = StringUtil::decodeEntities($value);

        return is_string($decoded) ? $decoded : $value;
    }
}
