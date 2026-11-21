<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcode\Site\Dispatcher;

use Hoochicken\Module\Qlcode\Site\Helper\CodeCleaner;
use Hoochicken\Module\Qlcode\Site\Helper\CodeParams;
use Hoochicken\Module\Qlcode\Site\Helper\PhpFile;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Log\Log;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Outputs the code of the module; with option "PHP" the code is written to a temporary file that the
 * layout includes, so the code sees the layout variables ($module, $params, $app, $input, $codeParams, ...).
 */
class Dispatcher extends AbstractModuleDispatcher
{
    private ?PhpFile $phpFile = null;

    public function dispatch(): void
    {
        try {
            parent::dispatch();
        } finally {
            $this->phpFile?->delete();
            $this->phpFile = null;
        }
    }

    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();
        /** @var Registry $params */
        $params = $data['params'];

        $php = (bool) $params->get('php', 0);
        $code = (new CodeCleaner())->clean((string) $params->get('code', ''), (int) $params->get('clean', CodeCleaner::NONE));

        $data['php'] = $php;
        $data['code'] = $code;
        $data['codeParams'] = CodeParams::parse($params->get('codeParams', ''), (bool) $params->get('codeReplaceQuotes', 1));
        $data['filenameTemp'] = null;

        if ($php && '' !== trim($code)) {
            $this->phpFile = PhpFile::create($code, $this->getTmpPath(), (int) $this->module->id);
            if (null === $this->phpFile) {
                Log::add(\sprintf('mod_qlcode %d: could not write temporary file to %s', $this->module->id, $this->getTmpPath()), Log::WARNING, 'mod_qlcode');
            }
            $data['filenameTemp'] = $this->phpFile?->getPath();
        }

        return $data;
    }

    private function getTmpPath(): string
    {
        $path = rtrim((string) $this->app->get('tmp_path', ''), '/\\');

        return '' !== $path ? $path : sys_get_temp_dir();
    }
}
