<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 */

namespace Catlyn\Bundle\QuillBundle;

use Catlyn\Extension\Bundle\AbstractCatlynBundle;
use Catlyn\Extension\Bundle\CatlynBundleAdminClassicInterface;
use Catlyn\Extension\Bundle\Traits\BundleAdminClassicTrait;
use Catlyn\Extension\Bundle\Traits\PackageVersionTrait;

class CatlynQuillBundle extends AbstractCatlynBundle implements CatlynBundleAdminClassicInterface
{
    use BundleAdminClassicTrait;
    use PackageVersionTrait;

    public function getPath(): string
    {
        return dirname(__DIR__);
    }

    public function getJsPaths(): array
    {
        return [
            '/bundles/catlynquill/quill/quill.js',
            '/bundles/catlynquill/quill-table-better/quill-table-better.js',
            '/bundles/catlynquill/js/editor.js',
        ];
    }

    public function getCssPaths(): array
    {
        return [
            '/bundles/catlynquill/css/editor.css',
            '/bundles/catlynquill/quill/quill.snow.css',
            '/bundles/catlynquill/quill/quill.bubble.css',
            '/bundles/catlynquill/quill-table-better/quill-table-better.css',
        ];
    }

    public function getEditmodeCssPaths(): array
    {
        return $this->getCssPaths();
    }

    public function getEditmodeJsPaths(): array
    {
        return $this->getJsPaths();
    }
}
