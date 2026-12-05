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

namespace Catlyn\Bundle\SeoBundle;

use Exception;
use Catlyn\Cache\RuntimeCache;
use Catlyn\Model\Tool\SettingsStore;

final class Config
{
    /**
     * @return array<string, string>
     *
     * @internal
     */
    public static function getRobotsConfig(): array
    {
        $config = [];
        if (RuntimeCache::isRegistered('catlyn_bundle_seo_config_robots')) {
            $config = RuntimeCache::get('catlyn_bundle_seo_config_robots');
        } else {
            try {
                $settingsStoreScope = 'robots.txt';
                $robotsSettingsIds = SettingsStore::getIdsByScope($settingsStoreScope);
                foreach ($robotsSettingsIds as $id) {
                    $robots = SettingsStore::get($id, $settingsStoreScope);
                    $siteId = preg_replace('/^robots\.txt\-/', '', $robots->getId());
                    $config[$siteId] = $robots->getData();
                }
            } catch (Exception $e) {
            }

            self::setRobotsConfig($config);
        }

        return $config;
    }

    /**
     * @param array<string, string> $config
     *
     * @internal
     */
    public static function setRobotsConfig(array $config): void
    {
        RuntimeCache::set('catlyn_bundle_seo_config_robots', $config);
    }
}
