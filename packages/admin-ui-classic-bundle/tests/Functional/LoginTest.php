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

class LoginTest extends AdminTestCase
{
    public function testLoginPageRenders(): void
    {
        $crawler = $this->client->request('GET', '/admin/login');

        $this->assertResponseCode(200);
        $this->assertCount(1, $crawler->filter('form input[name=username]'));
        $this->assertCount(1, $crawler->filter('form input[name=password]'));
    }

    public function testAdminRedirectsToLoginWhenLoggedOut(): void
    {
        $this->client->request('GET', '/admin/');

        $this->assertTrue($this->client->getResponse()->isRedirect());
        $this->assertStringContainsString('/admin/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testLoginWithValidCredentials(): void
    {
        $this->login();

        $this->assertTrue($this->client->getResponse()->isRedirect());
        $this->assertStringEndsWith('/admin/', (string) $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', '/admin/');
        $this->assertResponseCode(200);
    }

    public function testLoginWithWrongPassword(): void
    {
        $this->login('wrong-password');

        $this->assertStringContainsString('/admin/login', (string) $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', '/admin/');
        $this->assertTrue($this->client->getResponse()->isRedirect());
    }
}
