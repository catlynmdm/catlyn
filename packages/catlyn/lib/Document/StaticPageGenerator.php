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

namespace Catlyn\Document;

use Exception;
use Catlyn;
use Catlyn\Document\Renderer\DocumentRendererInterface;
use Catlyn\Http\Request\Resolver\StaticPageResolver;
use Catlyn\Logger;
use Catlyn\Model\Document;
use Catlyn\Model\Site;
use Catlyn\SystemSettingsConfig;
use Catlyn\Tool\Storage;
use Symfony\Component\Lock\LockFactory;

class StaticPageGenerator
{
    public function __construct(
        protected DocumentRendererInterface $documentRenderer,
        private LockFactory $lockFactory,
        protected SystemSettingsConfig $settingsConfig
    ) {
    }

    public function getStoragePath(Document\PageSnippet $document): string
    {
        $path = $document->getRealFullPath();

        if ($document instanceof Document\Page && $document->getPrettyUrl()) {
            $path = $document->getPrettyUrl();
        } elseif ($path === '/') {
            $path = '/%home';
        }

        $useMainDomain = \Catlyn\Config::getSystemConfiguration('documents')['static_page_generator']['use_main_domain'];
        if ($useMainDomain) {
            $systemConfig = $this->settingsConfig->getSystemSettingsConfig();
            $mainDomain = '/' . $systemConfig['general']['domain'];
            $returnPath = '';
            $pathInfo = pathinfo($path);
            if ($pathInfo['dirname'] != '') {
                $directories = explode('/', $pathInfo['dirname']);
                $directories = array_filter($directories);
                $pathString = '';
                foreach ($directories as $directory) {
                    $pathString .= '/' . $directory;
                    $doc = Document::getByPath($pathString);
                    $site = Site::getByRootId($doc->getId());
                    if ($site instanceof Site) {
                        $mainDomain = '/' . $site->getMainDomain();
                    } else {
                        $returnPath .= '/' . $directory;
                    }
                }
                $returnPath .= '/' . $pathInfo['basename'];
            }

            return $mainDomain . $returnPath . '.html';
        }

        return $path . '.html';
    }

    public function generate(Document\PageSnippet $document, array $params = []): bool
    {
        $storagePath = $this->getStoragePath($document);

        $storage = Storage::get('document_static');
        $startTime = microtime(true);

        $lockKey = 'document_static_' . $document->getId() . '_' . md5($storagePath);

        $lock = $this->lockFactory->createLock($lockKey);

        if ($params['is_cli'] ?? false) {
            $lock->acquire(true);
        }

        try {
            if (!$response = $params['response'] ?? false) {
                $response = $this->documentRenderer->render($document, [
                    'catlyn_static_page_generator' => true,
                    StaticPageResolver::ATTRIBUTE_CATLYN_STATIC_PAGE => true,
                ]);
            }

            $storage->write($storagePath, $response);
        } catch (Exception $e) {
            Logger::debug('Error generating static Page ' . $storagePath .': ' . $e->getMessage());

            return false;
        }

        Logger::debug('Static Page ' . $storagePath . ' generated in ' . (microtime(true) - $startTime) . ' seconds');

        if ($params['is_cli'] ?? false) {
            $lock->release();
            Catlyn::getKernel()->getContainer()->get('services_resetter')->reset();
        }

        return true;
    }

    /**
     *
     * @throws \League\Flysystem\FilesystemException
     */
    public function remove(Document\PageSnippet $document): void
    {
        $storagePath = $this->getStoragePath($document);
        $storage = Storage::get('document_static');

        $storage->delete($storagePath);
    }

    public function pageExists(Document\PageSnippet $document): bool
    {
        $storagePath = $this->getStoragePath($document);
        $storage = Storage::get('document_static');

        return $storage->fileExists($storagePath);
    }

    public function getLastModified(Document\PageSnippet $document): ?int
    {
        $storagePath = $this->getStoragePath($document);
        $storage = Storage::get('document_static');

        if ($storage->fileExists($storagePath)) {
            return $storage->lastModified($storagePath);
        }

        return null;
    }
}
