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
 * Removes line breaks (<br>, <br/>, <br />) an editor added to the code, see option "Clean code".
 */
final class CodeCleaner
{
    public const NONE = 0;
    public const JS = 1;
    public const CSS = 2;
    public const ALL = 3;

    private const BR = '~<br\s*/?>~i';

    public function clean(string $code, int $mode): string
    {
        return match ($mode) {
            self::JS => $this->cleanTag($code, 'script'),
            self::CSS => $this->cleanTag($code, 'style'),
            self::ALL => (string) preg_replace(self::BR, '', $code),
            default => $code,
        };
    }

    /**
     * Removes the line breaks inside every <script> / <style> block, the rest stays as it is.
     */
    public function cleanTag(string $code, string $tag): string
    {
        return (string) preg_replace_callback(
            '~<' . $tag . '\b[^>]*>.*?</' . $tag . '>~is',
            static fn(array $match): string => (string) preg_replace(self::BR, '', $match[0]),
            $code
        );
    }
}
