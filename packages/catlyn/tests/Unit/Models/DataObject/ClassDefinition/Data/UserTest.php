<?php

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

namespace Catlyn\Tests\Unit\Model\DataObject\ClassDefinition\Data;

use Catlyn;
use Catlyn\Model\DataObject\ClassDefinition\Data\User;
use Catlyn\Tests\Support\Test\TestCase;

class UserTest extends TestCase
{
    private const SAMPLE_USER_DATA = [
        'name' => 'catlynUser',
        'title' => 'Catlyn User',
        'tooltip' => '',
        'mandatory' => false,
        'noteditable' => false,
        'index' => false,
        'locked' => false,
        'style' => '',
        'permissions' => null,
        'datatype' => 'data',
        'fieldtype' => 'user',
        'relationType' => false,
        'invisible' => false,
        'visibleGridView' => false,
        'visibleSearch' => false,
        'blockedVarsForExport' => [],
        'options' => null,
        'width' => '',
        'defaultValue' => null,
        'optionsProviderClass' => null,
        'optionsProviderData' => null,
        'columnLength' => 190,
        'dynamicOptions' => false,
        'defaultValueGenerator' => '',
        'unique' => false,
    ];

    private bool $inAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inAdmin = Catlyn::inAdmin();
    }

    protected function tearDown(): void
    {
        if ($this->inAdmin) {
            Catlyn::setAdminMode();
        } else {
            Catlyn::unsetAdminMode();
        }

        parent::tearDown();
    }

    public function test__set_stateDoesNotPopulateSelectOptionsWhenNotInAdminMode(): void
    {
        Catlyn::unsetAdminMode();

        $user = User::__set_state(self::SAMPLE_USER_DATA);

        $this->assertEmpty($user->getOptions());
    }

    public function test__set_statePopulatesSelectOptionsIbAdminMode(): void
    {
        Catlyn::setAdminMode();

        $user = User::__set_state(self::SAMPLE_USER_DATA);

        $this->assertNotEmpty($user->getOptions());
    }
}
