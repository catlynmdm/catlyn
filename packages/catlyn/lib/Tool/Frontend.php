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

namespace Catlyn\Tool;

use Catlyn;
use Catlyn\Bundle\CoreBundle\EventListener\Frontend\FullPageCacheListener;
use Catlyn\Cache\RuntimeCache;
use Catlyn\Model\Document;
use Catlyn\Model\Site;

final class Frontend
{
    public static function isDocumentInSite(?Site $site, Document $document): bool
    {
        $siteRootDocument = $site?->getRootDocument();

        if (
            $siteRootDocument &&
            !str_starts_with($document->getRealFullPath() . '/', $siteRootDocument->getRealFullPath() . '/')
        ) {
            return false;
        }

        return true;
    }

    public static function isDocumentInCurrentSite(Document $document): bool
    {
        if (Site::isSiteRequest()) {
            $site = Site::getCurrentSite();
            if ($site instanceof Site) {
                return self::isDocumentInSite($site, $document);
            }
        }

        return true;
    }

    public static function getSiteForDocument(Document $document): ?Site
    {
        $siteIdOfDocument = self::getSiteIdForDocument($document);

        if (!$siteIdOfDocument) {
            return null;
        }

        return Site::getById($siteIdOfDocument);
    }

    public static function getSiteIdForDocument(Document $document): ?int
    {
        $siteMapping = self::getSiteMapping();

        foreach ($siteMapping as $sitePath => $id) {
            if (str_starts_with($document->getRealFullPath() . '/', $sitePath . '/')) {
                return $id;
            }
        }

        return null;
    }

    private static function getSiteMapping(): array
    {
        $cacheKey = 'sites_path_mapping';

        if (RuntimeCache::isRegistered($cacheKey)) {
            return RuntimeCache::get($cacheKey);
        }

        $siteMapping = Catlyn\Cache::load($cacheKey);

        if (!$siteMapping) {
            $siteMapping = [];
            $sites = new Site\Listing();
            $sites->setOrderKey(
                '(SELECT LENGTH(CONCAT(`path`, `key`)) FROM documents WHERE documents.id = sites.rootId) DESC',
                false
            );
            $sites = $sites->load();
            foreach ($sites as $site) {
                $siteMapping[$site->getRootPath()] = $site->getId();
            }
            Catlyn\Cache::save($siteMapping, $cacheKey, ['system', 'resource'], null, 997);
        }
        RuntimeCache::set($cacheKey, $siteMapping);

        return $siteMapping;
    }

    /**
     * @return false|array{enabled: true, lifetime: int|null}
     */
    public static function isOutputCacheEnabled(): bool|array
    {
        $cacheService = Catlyn::getContainer()->get(FullPageCacheListener::class);

        if ($cacheService->isEnabled()) {
            return [
                'enabled' => true,
                'lifetime' => $cacheService->getLifetime(),
            ];
        }

        return false;
    }
}
