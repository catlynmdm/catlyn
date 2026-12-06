<?php

declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace Catlyn\Tests\Unit\Tool;

use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\Tool\Text;

class TextToUtf8Test extends TestCase
{
    public static function provideStrings(): array
    {
        return [
            'ascii' => ['plain text', 'plain text'],
            'valid utf-8' => ["caf\u{e9} \u{20ac} \u{1F600}", "caf\u{e9} \u{20ac} \u{1F600}"],
            'latin-1' => ["caf\xE9", "caf\u{e9}"],
            'windows-1252' => ["\x80 \x93quoted\x94", "\u{20ac} \u{201c}quoted\u{201d}"],
            'undefined in windows-1252' => ["\x81\x8D\x8F\x90\x9D", "\u{81}\u{8d}\u{8f}\u{90}\u{9d}"],
            'mixed' => ["caf\xC3\xA9 and caf\xE9", "caf\u{e9} and caf\u{e9}"],
            'overlong' => ["\xC0\xAF", "\u{c0}\u{af}"],
            'surrogate' => ["\xED\xA0\x80", "\u{ed}\u{a0}\u{20ac}"],
            'truncated' => ["\xE2\x82", "\u{e2}\u{201a}"],
        ];
    }

    /**
     * @dataProvider provideStrings
     */
    public function testToUtf8(string $input, string $expected): void
    {
        $result = Text::toUtf8($input);

        $this->assertSame($expected, $result);
        $this->assertTrue(mb_check_encoding($result, 'UTF-8'));
    }
}
