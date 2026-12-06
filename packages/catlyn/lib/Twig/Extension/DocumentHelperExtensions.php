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

namespace Catlyn\Twig\Extension;

use Catlyn\Model\Document;
use Twig\Extension\AbstractExtension;
use Twig\TwigTest;

/**
 * @internal
 */
class DocumentHelperExtensions extends AbstractExtension
{
    public function getTests(): array
    {
        return [
            new TwigTest('catlyn_document', static function ($object) {
                return $object instanceof Document;
            }),
            new TwigTest('catlyn_document_email', static function ($object) {
                return $object instanceof Document\Email;
            }),
            new TwigTest('catlyn_document_folder', static function ($object) {
                return $object instanceof Document\Folder;
            }),
            new TwigTest('catlyn_document_hardlink', static function ($object) {
                return $object instanceof Document\Hardlink;
            }),
            new TwigTest('catlyn_document_page', static function ($object) {
                return $object instanceof Document\Page;
            }),
            new TwigTest('catlyn_document_link', static function ($object) {
                return $object instanceof Document\Link;
            }),
            new TwigTest('catlyn_document_page_snippet', static function ($object) {
                return $object instanceof Document\PageSnippet;
            }),
            new TwigTest('catlyn_document_snippet', static function ($object) {
                return $object instanceof Document\Snippet;
            }),
        ];
    }
}
