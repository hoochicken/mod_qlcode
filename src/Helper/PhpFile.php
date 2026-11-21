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
 * Temporary PHP file holding the module code, included by the layout and deleted afterwards.
 * A real file (instead of eval) keeps file/line information in errors and allows debugging.
 */
final class PhpFile
{
    private ?string $path = null;

    private function __construct() {}

    /**
     * @return self|null null if the file could not be written
     */
    public static function create(string $code, string $folder, int $moduleId): ?self
    {
        if (!is_dir($folder) || !is_writable($folder)) {
            return null;
        }
        $path = @tempnam($folder, 'mod_qlcode_' . $moduleId . '_');
        if (false === $path) {
            return null;
        }
        if (false === file_put_contents($path, $code, LOCK_EX)) {
            @unlink($path);
            return null;
        }

        $file = new self();
        $file->path = $path;

        return $file;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function delete(): void
    {
        if (null !== $this->path && is_file($this->path)) {
            unlink($this->path);
        }
        $this->path = null;
    }

    public function __destruct()
    {
        $this->delete();
    }
}
