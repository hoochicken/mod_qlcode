<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcode\Tests\Unit\Helper;

use Hoochicken\Module\Qlcode\Site\Helper\CodeParams;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CodeParams::class)]
final class CodeParamsTest extends TestCase
{
    /** @return array<string, array{mixed, bool, object}> */
    public static function values(): array
    {
        return [
            'empty' => ['', true, new \stdClass()],
            'whitespace' => ["  \n", true, new \stdClass()],
            'null' => [null, true, new \stdClass()],
            'json' => ['{"a":"1","b":{"c":2}}', false, (object) ['a' => '1', 'b' => (object) ['c' => 2]]],
            'single quotes replaced' => ["{'numContactId':'13'}", true, (object) ['numContactId' => '13']],
            // these used to throw a TypeError (return type stdClass)
            'invalid json' => ['{broken', true, new \stdClass()],
            'single quotes not replaced' => ["{'a':'1'}", false, new \stdClass()],
            'json list' => ['["x","y"]', true, (object) ['x', 'y']],
            'scalar json' => ['5', true, new \stdClass()],
            // plg_content_qlmodule passes JSON{...} values already decoded
            'object from qlmodule' => [(object) ['a' => 1], true, (object) ['a' => 1]],
            'array from Registry' => [['a' => 1], true, (object) ['a' => 1]],
        ];
    }

    #[DataProvider('values')]
    public function testParse(mixed $value, bool $replaceQuotes, object $expected): void
    {
        $this->assertEquals($expected, CodeParams::parse($value, $replaceQuotes));
    }
}
