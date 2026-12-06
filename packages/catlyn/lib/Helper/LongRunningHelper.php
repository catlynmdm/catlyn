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

namespace Catlyn\Helper;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ConnectionRegistry;
use Exception;
use LogicException;
use Monolog\Handler\HandlerInterface;
use Catlyn\Cache\RuntimeCache;
use Psr\Log\LoggerAwareTrait;

final class LongRunningHelper
{
    use LoggerAwareTrait;

    protected ConnectionRegistry $connectionRegistry;

    /**
     * @var string[]
     */
    protected array $catlynRuntimeCacheProtectedItems = [
        'Config_system',
        'catlyn_admin_user',
        'Config_website',
        'catlyn_error_document',
        'catlyn_site',
        'Catlyn_Db',
    ];

    protected array $monologHandlers = [];

    /**
     * @var string[]
     */
    protected array $tmpFilePaths = [];

    /**
     * LongRunningHelper constructor.
     *
     */
    public function __construct(ConnectionRegistry $connectionRegistry)
    {
        $this->connectionRegistry = $connectionRegistry;
    }

    public function cleanUp(array $options = []): void
    {
        $this->cleanupDoctrine();
        $this->cleanupMonolog();
        $this->cleanupCatlynRuntimeCache($options);
        $this->triggerPhpGarbageCollector();
    }

    protected function cleanupDoctrine(): void
    {
        try {
            foreach ($this->connectionRegistry->getConnections() as $name => $connection) {
                if (!($connection instanceof Connection)) {
                    throw new LogicException('Expected only instances of Connection');
                }
                if ($connection->isTransactionActive() === false) {
                    $connection->close();
                }
            }
        } catch (Exception $e) {
            // connection couldn't be established, this is e.g. the case when Catlyn isn't installed yet
        }
    }

    protected function triggerPhpGarbageCollector(): void
    {
        gc_enable();
        $collectedCycles = gc_collect_cycles();

        $this->logger->debug(sprintf('PHP garbage collector collected %d cycles', $collectedCycles));
    }

    protected function cleanupCatlynRuntimeCache(array $options = []): void
    {
        $options = $this->resolveOptions(__METHOD__, $options);

        $protectedItems = $this->catlynRuntimeCacheProtectedItems;

        if (isset($options['keepItems']) && is_array($options['keepItems']) && count($options['keepItems']) > 0) {
            $protectedItems = array_merge($protectedItems, $options['keepItems']);
        }

        RuntimeCache::clear($protectedItems);
    }

    public function addCatlynRuntimeCacheProtectedItems(array $items): void
    {
        $this->catlynRuntimeCacheProtectedItems = array_merge($this->catlynRuntimeCacheProtectedItems, $items);
        $this->catlynRuntimeCacheProtectedItems = array_unique($this->catlynRuntimeCacheProtectedItems);
    }

    public function removeCatlynRuntimeCacheProtectedItems(array $items): void
    {
        foreach ($this->catlynRuntimeCacheProtectedItems as $item) {
            $key = array_search($item, $this->catlynRuntimeCacheProtectedItems);
            if ($key !== false) {
                unset($this->catlynRuntimeCacheProtectedItems[$key]);
            }
        }
    }

    protected function cleanupMonolog(): void
    {
        foreach ($this->monologHandlers as $handler) {
            $handler->close();
        }
    }

    /**
     * @internal
     *
     */
    public function addMonologHandler(HandlerInterface $handler): void
    {
        $this->monologHandlers[] = $handler;
    }

    protected function resolveOptions(string $method, array $options): array
    {
        $name = preg_replace('@[^\:]+\:\:cleanup@', '', $method);
        $name = lcfirst($name);
        if (isset($options[$name])) {
            return $options[$name];
        }

        return [];
    }

    /**
     * @internal
     * Register a temp file which will be deleted on next call of cleanUp()
     */
    public function addTmpFilePath(string $tmpFilePath): void
    {
        $this->tmpFilePaths[] = $tmpFilePath;
    }

    public function deleteTemporaryFiles(): void
    {
        foreach ($this->tmpFilePaths as $tmpFilePath) {
            @unlink($tmpFilePath);
        }
        $this->tmpFilePaths = [];
    }
}
