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

use __PHP_Incomplete_Class;
use Catlyn\Model\User;
use Catlyn\Security\User\User as SecurityUser;
use Catlyn\Tests\Support\Helper\Serialize\WakeupProbe;
use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\Tool\Authentication;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * Covers the restoring of the admin security token from the session.
 *
 * @internal
 */
final class AuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WakeupProbe::$woken = false;
    }

    private function unserializeToken(string $serializedToken): mixed
    {
        $authentication = new class() extends Authentication {
            public static function unserializeToken(string $serializedToken): mixed
            {
                return static::safelyUnserialize($serializedToken);
            }
        };

        return $authentication::unserializeToken($serializedToken);
    }

    private function createToken(): UsernamePasswordToken
    {
        $user = new User();
        $user->setName('token-user');

        return new UsernamePasswordToken(new SecurityUser($user), 'catlyn_admin', ['ROLE_CATLYN_USER']);
    }

    public function testRestoresTheSecurityToken(): void
    {
        $token = $this->unserializeToken(serialize($this->createToken()));

        $this->assertInstanceOf(UsernamePasswordToken::class, $token);
        $this->assertInstanceOf(SecurityUser::class, $token->getUser());
        $this->assertSame('token-user', $token->getUser()->getUserIdentifier());
    }

    public function testDoesNotRestoreOtherClasses(): void
    {
        $result = $this->unserializeToken(serialize(new WakeupProbe()));

        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $result);
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testDoesNotRestoreOtherClassesNestedInTheToken(): void
    {
        $token = $this->createToken();
        $token->setAttribute('probe', new WakeupProbe());

        $result = $this->unserializeToken(serialize($token));

        $this->assertInstanceOf(UsernamePasswordToken::class, $result);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $result->getAttribute('probe'));
        $this->assertFalse(WakeupProbe::$woken);
    }
}
