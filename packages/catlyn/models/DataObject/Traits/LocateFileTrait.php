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

namespace Catlyn\Model\DataObject\Traits;

/**
 * @internal
 */
trait LocateFileTrait
{
    protected function locateDefinitionFile(string $key, string $pathTemplate): string
    {
        $customFile = sprintf('%s/' . $pathTemplate, CATLYN_CUSTOM_CONFIGURATION_CLASS_DEFINITION_DIRECTORY, $key);

        if (is_file($customFile)) {
            return $customFile;
        }

        return sprintf('%s/' . $pathTemplate, CATLYN_CLASS_DEFINITION_DIRECTORY, $key);
    }

    protected function locateFile(string $key, string $pathTemplate): string
    {
        $customFile = sprintf('%s/' . $pathTemplate, CATLYN_CUSTOM_CONFIGURATION_CLASS_DEFINITION_DIRECTORY, $key);

        if (is_file($customFile)) {
            return $customFile;
        }

        return sprintf('%s/' . $pathTemplate, CATLYN_CLASS_DIRECTORY, $key);
    }
}
