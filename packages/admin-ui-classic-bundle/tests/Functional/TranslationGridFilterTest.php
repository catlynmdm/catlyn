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

use Catlyn\Model\Translation;

/**
 * Filters of the shared translations grid: only known columns may be filtered on.
 */
class TranslationGridFilterTest extends AdminTestCase
{
    private const KEY = 'grid-filter-test-key';

    private string $csrf;

    protected function _before(): void
    {
        parent::_before();
        $this->login();
        $this->csrf = $this->csrfToken();

        if (!Translation::getByKey(self::KEY)) {
            $translation = new Translation();
            $translation->setDomain(Translation::DOMAIN_DEFAULT);
            $translation->setKey(self::KEY);
            $translation->setCreationDate(time());
            $translation->setModificationDate(time());
            $translation->addTranslation('en', 'Grid filter test');
            $translation->save();
        }
    }

    private function load(array $filters): array
    {
        $params = ['domain' => Translation::DOMAIN_DEFAULT, 'limit' => 50, 'start' => 0];
        if ($filters) {
            $params['filter'] = json_encode($filters);
        }

        return $this->adminJson('POST', '/admin/translation/translations', $params, $this->csrf);
    }

    public function testColumnFiltersWork(): void
    {
        $data = $this->load([['property' => 'key', 'type' => 'string', 'value' => self::KEY]]);
        $this->assertSame(1, $data['total']);

        $data = $this->load([
            ['property' => 'key', 'type' => 'string', 'value' => self::KEY],
            ['property' => 'creationDate', 'type' => 'date', 'operator' => 'gt', 'value' => '2000-01-01'],
        ]);
        $this->assertSame(1, $data['total']);

        $data = $this->load([
            ['property' => 'key', 'type' => 'string', 'value' => self::KEY],
            ['property' => 'creationDate', 'type' => 'date', 'operator' => 'lt', 'value' => '2000-01-01'],
        ]);
        $this->assertSame(0, $data['total']);

        // day comparison depends on the database time zone: only check that the query runs
        $data = $this->load([
            ['property' => 'key', 'type' => 'string', 'value' => self::KEY],
            ['property' => 'modificationDate', 'type' => 'date', 'operator' => 'eq', 'value' => date('Y-m-d')],
        ]);
        $this->assertTrue($data['success']);
    }

    public function testUnknownPropertiesAreIgnored(): void
    {
        $unfiltered = $this->load([])['total'];

        foreach (['creationDate) OR (1=1', 'creationDate`', 'no_such_column', 'key, text'] as $property) {
            foreach (['date', 'string'] as $type) {
                $data = $this->load([['property' => $property, 'type' => $type, 'operator' => 'gt', 'value' => '2000-01-01']]);

                $this->assertTrue($data['success'], $property);
                $this->assertSame($unfiltered, $data['total'], $property);
            }
        }
    }
}
