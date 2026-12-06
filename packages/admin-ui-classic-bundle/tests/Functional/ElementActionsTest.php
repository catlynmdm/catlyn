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

namespace Catlyn\Bundle\AdminBundle\Tests\Functional;

use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\Document;

/**
 * Write actions from the admin UI: they read POST parameters and need the CSRF header.
 */
class ElementActionsTest extends AdminTestCase
{
    private string $csrf;

    protected function _before(): void
    {
        parent::_before();
        $this->login();
        $this->csrf = $this->csrfToken();
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->client->request('POST', '/admin/object/add-folder', ['parentId' => 1, 'key' => 'no-csrf']);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
        $this->assertNull(DataObject::getByPath('/no-csrf'));
    }

    public function testAddObjectFolder(): void
    {
        $data = $this->adminJson('POST', '/admin/object/add-folder', ['parentId' => 1, 'key' => 'smoke-objects'], $this->csrf);

        $this->assertTrue($data['success']);
        $folder = DataObject::getByPath('/smoke-objects', ['force' => true]);
        $this->assertInstanceOf(DataObject\Folder::class, $folder);

        $loaded = $this->adminJson('GET', '/admin/object/get-folder', ['id' => $folder->getId()]);
        $this->assertSame('smoke-objects', $loaded['general']['key'] ?? $loaded['general']['o_key'] ?? null);
    }

    public function testAddAssetFolder(): void
    {
        $data = $this->adminJson('POST', '/admin/asset/add-folder', ['parentId' => 1, 'name' => 'smoke-assets'], $this->csrf);

        $this->assertTrue($data['success']);
        $this->assertInstanceOf(Asset\Folder::class, Asset::getByPath('/smoke-assets', ['force' => true]));
    }

    public function testAddDocumentFolder(): void
    {
        $data = $this->adminJson('POST', '/admin/document/add', [
            'parentId' => 1,
            'key' => 'smoke-docs',
            'type' => 'folder',
        ], $this->csrf);

        $this->assertTrue($data['success']);
        $this->assertInstanceOf(Document\Folder::class, Document::getByPath('/smoke-docs', ['force' => true]));
    }
}
