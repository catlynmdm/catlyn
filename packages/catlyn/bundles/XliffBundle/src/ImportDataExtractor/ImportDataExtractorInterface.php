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

namespace Catlyn\Bundle\XliffBundle\ImportDataExtractor;

use Exception;
use Catlyn\Bundle\XliffBundle\AttributeSet\AttributeSet;

interface ImportDataExtractorInterface
{
    /**
     *
     *
     * @throws Exception
     */
    public function extractElement(string $importId, int $stepId): ?AttributeSet;

    public function getImportFilePath(string $importId): string;

    /**
     *
     *
     * @throws Exception
     */
    public function countSteps(string $importId): int;
}
