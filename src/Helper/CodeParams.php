<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcode\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns the option "Params" into the $codeParams object available in the PHP code.
 * The option is a JSON string; plg_content_qlmodule may also pass it already decoded.
 */
final class CodeParams
{
    /**
     * @param mixed $value             JSON string (single quotes allowed if $replaceQuotes), object or array
     * @param bool  $replaceQuotes     replace ' by " before decoding
     */
    public static function parse(mixed $value, bool $replaceQuotes = true): object
    {
        if (\is_object($value)) {
            return $value;
        }
        if (\is_array($value)) {
            return (object) $value;
        }
        if (!\is_string($value) || '' === trim($value)) {
            return new \stdClass();
        }

        $json = $replaceQuotes ? str_replace("'", '"', $value) : $value;
        $decoded = json_decode($json);

        return match (true) {
            \is_object($decoded) => $decoded,
            \is_array($decoded) => (object) $decoded,
            default => new \stdClass(),
        };
    }
}
