<?php

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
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
