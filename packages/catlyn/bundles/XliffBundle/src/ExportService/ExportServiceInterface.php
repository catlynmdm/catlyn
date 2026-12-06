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

namespace Catlyn\Bundle\XliffBundle\ExportService;

use Exception;
use Catlyn\Bundle\XliffBundle\ExportService\Exporter\ExporterInterface;
use Catlyn\Bundle\XliffBundle\TranslationItemCollection\TranslationItemCollection;

interface ExportServiceInterface
{
    /**
     *
     *
     * @throws Exception
     */
    public function exportTranslationItems(TranslationItemCollection $translationItems, string $sourceLanguage, array $targetLanguages, ?string $exportId = null): string;

    public function getTranslationExporter(): ExporterInterface;
}
