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

namespace Catlyn\Bundle\SeoBundle\Sitemap\Document;

use Catlyn\Bundle\SeoBundle\Sitemap\UrlGeneratorInterface;
use Catlyn\Model\Document;
use Catlyn\Model\Site;

interface DocumentUrlGeneratorInterface extends UrlGeneratorInterface
{
    public function generateDocumentUrl(Document $document, Site $site = null, array $options = []): string;
}
