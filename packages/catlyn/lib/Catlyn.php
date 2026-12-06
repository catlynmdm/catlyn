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

use Catlyn\Cache;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\KernelInterface;

class Catlyn
{
    private static bool $adminMode = false;

    private static bool $shutdownEnabled = true;

    private static ?KernelInterface $kernel = null;

    public static function inDebugMode(): bool
    {
        return self::getKernel()->isDebug();
    }

    public static function inDevMode(): bool
    {
        if (!isset($_SERVER['CATLYN_DEV_MODE']) || !is_bool($_SERVER['CATLYN_DEV_MODE'])) {
            $value = $_SERVER['CATLYN_DEV_MODE'] ?? false;
            if (!is_bool($value)) {
                $value = filter_var($value, \FILTER_VALIDATE_BOOLEAN);
            }
            $_SERVER['CATLYN_DEV_MODE'] = (bool) $value;
        }

        return $_SERVER['CATLYN_DEV_MODE'];
    }

    /**
     * switches catlyn into the admin mode - there you can access also unpublished elements, ....
     *
     * @internal
     */
    public static function setAdminMode(): void
    {
        self::$adminMode = true;
    }

    /**
     * switches back to the non admin mode, where unpublished elements are invisible
     *
     * @internal
     */
    public static function unsetAdminMode(): void
    {
        self::$adminMode = false;
    }

    /**
     * check if the process is currently in admin mode or not
     */
    public static function inAdmin(): bool
    {
        return self::$adminMode;
    }

    public static function isInstalled(): bool
    {
        try {
            \Catlyn\Db::get()->fetchOne('SELECT id FROM assets LIMIT 1');

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * @internal
     */
    public static function getEventDispatcher(): EventDispatcherInterface
    {
        return self::getContainer()->get('event_dispatcher');
    }

    /**
     * @internal
     */
    public static function getKernel(): ?KernelInterface
    {
        return self::$kernel;
    }

    /**
     * @internal
     */
    public static function hasKernel(): bool
    {
        if (self::$kernel) {
            return true;
        }

        return false;
    }

    /**
     * @internal
     */
    public static function setKernel(KernelInterface $kernel): void
    {
        self::$kernel = $kernel;
    }

    /**
     * Accessing the container this way is discouraged as dependencies should be wired through the container instead of
     * needing to access the container directly. This exists mainly for compatibility with legacy code.
     *
     * @internal
     *
     * @deprecated this method just exists for legacy reasons and shouldn't be used in new code
     */
    public static function getContainer(): ?ContainerInterface
    {
        return static::getKernel()->getContainer();
    }

    /**
     * @internal
     */
    public static function hasContainer(): bool
    {
        if (static::hasKernel()) {
            try {
                $container = static::getContainer();
                if ($container) {
                    return true;
                }
            } catch (\LogicException) {
            }
        }

        return false;
    }

    /**
     * Forces a garbage collection.
     */
    public static function collectGarbage(array $keepItems = []): void
    {
        $longRunningHelper = self::getContainer()->get(\Catlyn\Helper\LongRunningHelper::class);
        $longRunningHelper->cleanUp([
            'catlynRuntimeCache' => [
                'keepItems' => $keepItems,
            ],
        ]);
    }

    /**
     * Deletes temporary files which got created during the runtime of current process
     */
    public static function deleteTemporaryFiles(): void
    {
        /** @var \Catlyn\Helper\LongRunningHelper $longRunningHelper */
        $longRunningHelper = self::getContainer()->get(\Catlyn\Helper\LongRunningHelper::class);
        $longRunningHelper->deleteTemporaryFiles();
    }

    /**
     * this method is called with register_shutdown_function() and writes all data queued into the cache
     *
     * @internal
     */
    public static function shutdown(): void
    {
        try {
            self::getContainer();
        } catch (\LogicException $e) {
            return;
        }

        if (self::$shutdownEnabled && self::isInstalled()) {
            // write and clean up cache
            Cache::shutdown();
        }
    }

    /**
     * @internal
     */
    public static function disableShutdown(): void
    {
        self::$shutdownEnabled = false;
    }

    /**
     * @internal
     */
    public static function enableShutdown(): void
    {
        self::$shutdownEnabled = true;
    }

    /**
     * @internal
     */
    public static function disableMinifyJs(): bool
    {
        if (self::inDevMode()) {
            return true;
        }

        // magic parameter for debugging ExtJS stuff
        if (array_key_exists('unminified_js', $_REQUEST) && self::inDebugMode()) {
            return true;
        }

        return false;
    }
}
