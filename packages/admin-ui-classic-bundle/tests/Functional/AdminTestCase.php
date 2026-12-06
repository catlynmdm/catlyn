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

use Catlyn\Model\User;
use Catlyn\Tool\Authentication;
use Codeception\Test\Unit;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

abstract class AdminTestCase extends Unit
{
    protected const USERNAME = 'smoke-admin';

    protected const PASSWORD = 'smoke-Password-1';

    protected KernelBrowser $client;

    protected function _before(): void
    {
        $container = $this->getModule('\Catlyn\Tests\Support\Helper\Catlyn')->getContainer();
        $this->client = $container->get('test.client');
        $this->client->followRedirects(false);

        if (!User::getByName(self::USERNAME)) {
            User::create([
                'parentId' => 0,
                'username' => self::USERNAME,
                'password' => Authentication::getPasswordHash(self::USERNAME, self::PASSWORD),
                'active' => true,
                'admin' => true,
            ]);
        }
    }

    protected function login(string $password = self::PASSWORD): void
    {
        // same flow as the browser: the login page hands out the CSRF token
        $crawler = $this->client->request('GET', '/admin/login');
        $this->client->request('POST', '/admin/login/login', [
            'username' => self::USERNAME,
            'password' => $password,
            'csrfToken' => (string) $crawler->filter('input[name=csrfToken]')->attr('value'),
        ]);
    }

    protected function csrfToken(): string
    {
        $crawler = $this->client->request('GET', '/admin/');
        $this->assertResponseCode(200);

        return (string) $crawler->filter('input[name=csrfToken]')->attr('value');
    }

    /**
     * Sends an admin request and returns the decoded JSON body.
     */
    protected function adminJson(string $method, string $uri, array $params = [], ?string $csrf = null): array
    {
        $server = $csrf ? ['HTTP_X_CATLYN_CSRF_TOKEN' => $csrf] : [];
        $this->client->request($method, $uri, $params, [], $server);
        $this->assertResponseCode(200, $uri);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        $this->assertIsArray($data, $uri . ' did not return JSON');

        return $data;
    }

    protected function assertResponseCode(int $expected, string $context = ''): void
    {
        $response = $this->client->getResponse();
        $this->assertSame(
            $expected,
            $response->getStatusCode(),
            trim($context . ' ' . substr((string) $response->getContent(), 0, 500))
        );
    }
}
