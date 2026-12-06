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

namespace Catlyn\Event;

final class FullPageCacheEvents
{
    /**
     * Fired when the full page chage determines if it should disable
     * the cache due to existing session data. Keys handled in this
     * event will be ignored when checking if the session has any data.
     *
     * @Event("Catlyn\Event\Cache\FullPage\IgnoredSessionKeysEvent")
     *
     * @var string
     */
    const IGNORED_SESSION_KEYS = 'catlyn.cache.full_page.ignored_session_keys';

    /**
     * Fired to determine if a response should be cached.
     *
     * @Event("Catlyn\Event\Cache\FullPage\CacheResponseEvent")
     *
     * @var string
     */
    const CACHE_RESPONSE = 'catlyn.cache.full_page.cache_response';

    /**
     * Fired before the response is written to cache. Can be used to set or purge
     * data on the cached response.
     *
     * @Event("Catlyn\Event\Cache\FullPage\PrepareResponseEvent")
     *
     * @var string
     */
    const PREPARE_RESPONSE = 'catlyn.cache.full_page.prepare_response';

    /**
     * Fired before the response is written to cache. Can be used to add tags
     * to the cached response.
     *
     * @Event("Catlyn\Event\Cache\FullPage\PrepareTagsEvent")
     *
     * @var string
     */
    const PREPARE_TAGS = 'catlyn.cache.full_page.prepare_tags';
}
