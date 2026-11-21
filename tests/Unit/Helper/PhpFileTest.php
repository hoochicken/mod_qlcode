<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcode\Tests\Unit\Helper;

use Hoochicken\Module\Qlcode\Site\Helper\PhpFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpFile::class)]
final class PhpFileTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/qlcode_' . uniqid();
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->folder . '/*') ?: []);
        rmdir($this->folder);
    }

    public function testCreateWritesCodeAndDeleteRemovesIt(): void
    {
        $file = PhpFile::create('<?php echo 1;', $this->folder, 115);

        $this->assertNotNull($file);
        $path = $file->getPath();
        $this->assertStringStartsWith($this->folder . '/mod_qlcode_115_', $path);
        $this->assertSame('<?php echo 1;', file_get_contents($path));

        $file->delete();
        $this->assertFileDoesNotExist($path);
        $this->assertNull($file->getPath());
        $file->delete(); // twice is fine
    }

    public function testFileIsRemovedWhenObjectIsGone(): void
    {
        // e.g. the module code dies with an exception before the dispatcher cleans up
        $path = PhpFile::create('x', $this->folder, 1)->getPath();

        $this->assertFileDoesNotExist($path);
    }

    public function testMissingFolderReturnsNull(): void
    {
        $this->assertNull(PhpFile::create('x', $this->folder . '/missing', 1));
    }
}
