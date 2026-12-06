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

/**
 * Endpoints the admin UI calls when it starts and when the main trees open.
 */
class MainScreensTest extends AdminTestCase
{
    protected function _before(): void
    {
        parent::_before();
        $this->login();
    }

    public function testAdminIndexRenders(): void
    {
        $crawler = $this->client->request('GET', '/admin/');

        $this->assertResponseCode(200);
        $this->assertNotEmpty($crawler->filter('input[name=csrfToken]')->attr('value'));
    }

    /**
     * @dataProvider jsonEndpoints
     */
    public function testJsonEndpoint(string $uri, array $params, ?string $expectedKey): void
    {
        $data = $this->adminJson('GET', $uri, $params);

        if ($expectedKey !== null) {
            $this->assertArrayHasKey($expectedKey, $data, $uri);
        }
    }

    public static function jsonEndpoints(): array
    {
        return [
            'object tree' => ['/admin/object/tree-get-children-by-id', ['node' => 1, 'limit' => 30, 'start' => 0, 'view' => ''], 'nodes'],
            'asset tree' => ['/admin/asset/tree-get-children-by-id', ['node' => 1, 'limit' => 30, 'start' => 0, 'view' => ''], 'nodes'],
            'document tree' => ['/admin/document/tree-get-children-by-id', ['node' => 1, 'limit' => 30, 'start' => 0, 'view' => ''], 'nodes'],
            'class tree' => ['/admin/class/get-tree', [], null],
            'user tree' => ['/admin/user/tree-get-children-by-id', ['node' => 0], null],
            'admin languages' => ['/admin/settings/get-available-admin-languages', [], null],
            'system settings' => ['/admin/settings/get-system', [], 'values'],
            'object get' => ['/admin/object/get-folder', ['id' => 1], 'general'],
            'search' => ['/admin/bundle/search/search/find', ['query' => '*', 'type' => 'object', 'start' => 0, 'limit' => 10], 'data'],
        ];
    }

    public function testCurrentUserScript(): void
    {
        $this->client->request('GET', '/admin/user/get-current-user');

        $this->assertResponseCode(200);
        $this->assertStringContainsString(self::USERNAME, (string) $this->client->getResponse()->getContent());
    }
}
