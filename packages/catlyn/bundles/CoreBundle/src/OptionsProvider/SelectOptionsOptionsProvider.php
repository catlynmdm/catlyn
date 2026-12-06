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

namespace Catlyn\Bundle\CoreBundle\OptionsProvider;

use Exception;
use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\ClassDefinition\DynamicOptionsProvider\SelectOptionsProviderInterface;
use Catlyn\Model\DataObject\SelectOptions\Config;
use Catlyn\Model\DataObject\SelectOptions\Data\SelectOption;

class SelectOptionsOptionsProvider implements SelectOptionsProviderInterface
{
    public function getOptions(array $context, Data $fieldDefinition): array
    {
        if (!$fieldDefinition instanceof Data\OptionsProviderInterface) {
            return [];
        }

        $configurationId = $fieldDefinition->getOptionsProviderData();
        $selectOptionsConfiguration = Config::getById($configurationId);
        if ($selectOptionsConfiguration === null) {
            throw new Exception('Missing select options configuration ' . $configurationId, 1677137682677);
        }

        return array_map(
            fn (SelectOption $selectOption) => [
                'value' => $selectOption->getValue(),
                'key' => $selectOption->getLabel(),
            ],
            $selectOptionsConfiguration->getSelectOptions(),
        );
    }

    public function hasStaticOptions(array $context, Data $fieldDefinition): bool
    {
        return true;
    }

    public function getDefaultValue(array $context, Data $fieldDefinition): ?string
    {
        if ($fieldDefinition instanceof Data\Select) {
            return $fieldDefinition->getDefaultValue();
        }

        return null;
    }
}
