<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcode\Tests\Unit\Helper;

use Hoochicken\Module\Qlcode\Site\Helper\CodeCleaner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CodeCleaner::class)]
final class CodeCleanerTest extends TestCase
{
    private const CODE = "<p>Text<br />more</p>\n<script type=\"module\">\nlet a = 1;<br />\nlet b = 2;<br>\n</script>\n<style>\n.a{color:red}<br/>\n</style>";

    /** @return array<string, array{int, string}> */
    public static function modes(): array
    {
        return [
            'none' => [CodeCleaner::NONE, self::CODE],
            // the old cleanJs() returned an empty string as soon as a <script> was found
            'js' => [CodeCleaner::JS, "<p>Text<br />more</p>\n<script type=\"module\">\nlet a = 1;\nlet b = 2;\n</script>\n<style>\n.a{color:red}<br/>\n</style>"],
            'css' => [CodeCleaner::CSS, "<p>Text<br />more</p>\n<script type=\"module\">\nlet a = 1;<br />\nlet b = 2;<br>\n</script>\n<style>\n.a{color:red}\n</style>"],
            'all' => [CodeCleaner::ALL, "<p>Textmore</p>\n<script type=\"module\">\nlet a = 1;\nlet b = 2;\n</script>\n<style>\n.a{color:red}\n</style>"],
            'unknown mode' => [99, self::CODE],
        ];
    }

    #[DataProvider('modes')]
    public function testClean(int $mode, string $expected): void
    {
        $this->assertSame($expected, (new CodeCleaner())->clean(self::CODE, $mode));
    }

    public function testSeveralBlocksAreCleaned(): void
    {
        $code = '<script>a<br>b</script>x<br>y<SCRIPT>c<BR />d</SCRIPT>';

        $this->assertSame('<script>ab</script>x<br>y<SCRIPT>cd</SCRIPT>', (new CodeCleaner())->clean($code, CodeCleaner::JS));
    }

    public function testCodeWithoutBlocksIsUnchanged(): void
    {
        $this->assertSame('<p>a<br>b</p>', (new CodeCleaner())->clean('<p>a<br>b</p>', CodeCleaner::JS));
        $this->assertSame('<p>a<br>b</p>', (new CodeCleaner())->clean('<p>a<br>b</p>', CodeCleaner::CSS));
    }
}
