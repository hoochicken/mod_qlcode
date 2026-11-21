<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Variables available here and in the module's PHP code:
 * @var \stdClass                            $module
 * @var \Joomla\Registry\Registry            $params
 * @var \Joomla\CMS\Application\CMSApplication $app
 * @var \Joomla\Input\Input                  $input
 * @var object                               $template
 * @var bool                                 $php           option "PHP"
 * @var string                               $code          the code (cleaned according to option "Clean code")
 * @var object                               $codeParams    option "Params" as object
 * @var string|null                          $filenameTemp  temporary file with the code (PHP only)
 */

\defined('_JEXEC') or die;

if (!$php) {
    echo $code;
    return;
}

if (null !== $filenameTemp) {
    include $filenameTemp;
}
