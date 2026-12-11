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

namespace Catlyn\Tests\Unit\CustomReports;

use Catlyn\Bundle\CustomReportsBundle\Tool\Config;
use Catlyn\Model\User;
use Catlyn\Tests\Support\Test\TestCase;

/**
 * Custom report sharing decides who may open a report, load its data, chart or export it.
 */
class ReportSharingTest extends TestCase
{
    /**
     * @var array<User|User\Role>
     */
    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $item) {
            $item->delete();
        }
        $this->created = [];

        parent::tearDown();
    }

    private function createUser(array $roleIds = [], bool $admin = false): User
    {
        $user = new User();
        $user->setName('report-share-' . uniqid());
        $user->setPermissions(['reports']);
        $user->setRoles($roleIds);
        $user->setAdmin($admin);
        $user->save();

        return $this->created[] = $user;
    }

    private function createRole(): User\Role
    {
        $role = new User\Role();
        $role->setName('report-share-role-' . uniqid());
        $role->save();

        return $this->created[] = $role;
    }

    private function report(): Config
    {
        $report = new Config();
        $report->setName('secret-report');
        $report->setShareGlobally(false);

        return $report;
    }

    public function testNotSharedReportIsDenied(): void
    {
        $this->assertFalse($this->report()->isSharedWithUser($this->createUser()));
    }

    public function testGloballySharedReportIsAllowed(): void
    {
        $report = $this->report();
        $report->setShareGlobally(true);

        $this->assertTrue($report->isSharedWithUser($this->createUser()));
    }

    public function testAdminSeesEveryReport(): void
    {
        $this->assertTrue($this->report()->isSharedWithUser($this->createUser([], true)));
    }

    public function testReportSharedWithUser(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();

        $report = $this->report();
        $report->setSharedUserNames([$user->getName()]);

        $this->assertTrue($report->isSharedWithUser($user));
        $this->assertFalse($report->isSharedWithUser($other));
    }

    public function testReportSharedWithRole(): void
    {
        $role = $this->createRole();
        $member = $this->createUser([$role->getId()]);
        $other = $this->createUser();

        $report = $this->report();
        $report->setSharedRoleNames([$role->getName()]);

        $this->assertTrue($report->isSharedWithUser($member));
        $this->assertFalse($report->isSharedWithUser($other));
    }
}
