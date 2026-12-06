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
