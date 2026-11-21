<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcode\Tests\Unit\Template;

use Hoochicken\Module\Qlcode\Site\Helper\PhpFile;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class TemplateTest extends TestCase
{
    private static function render(array $vars): string
    {
        $vars += [
            'module' => (object) ['id' => 7, 'title' => 'Code module'],
            'params' => new Registry(['foo' => 'bar']),
            'app' => null, 'input' => null, 'template' => null,
            'codeParams' => (object) ['name' => 'World'],
            'filenameTemp' => null,
        ];
        // same as AbstractModuleDispatcher::dispatch(): extract, then require the layout
        $loader = static function (array $displayData): string {
            extract($displayData);
            unset($displayData);
            ob_start();
            require __DIR__ . '/../../../tmpl/default.php';
            return (string) ob_get_clean();
        };

        return $loader($vars);
    }

    public function testHtmlIsPrintedAsIs(): void
    {
        $this->assertSame('<b>Hi</b><?php echo 1; ?>', self::render(['php' => false, 'code' => '<b>Hi</b><?php echo 1; ?>']));
    }

    public function testPhpCodeSeesTheLayoutVariables(): void
    {
        $code = '<p><?php echo $codeParams->name, " ", $module->id, " ", $params->get("foo"), " ", $module->title; ?></p>';
        $file = PhpFile::create($code, sys_get_temp_dir(), 7);

        $html = self::render(['php' => true, 'code' => $code, 'filenameTemp' => $file->getPath()]);

        $this->assertSame('<p>World 7 bar Code module</p>', $html);
    }

    public function testPhpCodeMayReturnEarly(): void
    {
        // the site's cookie module starts with "if (empty($_COOKIE)) return;"
        $file = PhpFile::create('<?php if (true) return; echo "never";', sys_get_temp_dir(), 7);

        $this->assertSame('', self::render(['php' => true, 'code' => 'x', 'filenameTemp' => $file->getPath()]));
    }

    public function testMissingTempFileOutputsNothing(): void
    {
        $this->assertSame('', self::render(['php' => true, 'code' => '<?php echo 1;']));
    }
}
