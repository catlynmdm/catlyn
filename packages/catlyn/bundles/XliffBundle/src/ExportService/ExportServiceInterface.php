<?php
declare(strict_types=1);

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
    public function exportTranslationItems(TranslationItemCollection $translationItems, string $sourceLanguage, array $targetLanguages, string $exportId = null): string;

    public function getTranslationExporter(): ExporterInterface;
}
