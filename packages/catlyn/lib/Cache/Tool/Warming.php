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

namespace Catlyn\Cache\Tool;

use Catlyn;
use Catlyn\Cache;
use Catlyn\Logger;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\Document;
use Catlyn\Model\Element;

/**
 * @internal
 */
class Warming
{
    protected static int $perIteration = 20;

    protected static int $timoutBetweenIteration = 2;

    public static function documents(?array $types = null): void
    {
        if (empty($types)) {
            $types = ['page', 'snippet', 'folder', 'link'];
        }

        $list = new Document\Listing();
        $list->setCondition("`type` IN ('" . implode("','", $types) . "')");

        self::loadToCache($list);
    }

    public static function objects(?array $types = null, ?array $classes = null): void
    {
        if (empty($types)) {
            $types = DataObject::$types;
        }

        $classesCondition = '';
        if (!empty($classes)) {
            $classesCondition .= " AND className IN ('" . implode("','", $classes) . "')";
        }

        $list = new DataObject\Listing();
        $list->setCondition("`type` IN ('" . implode("','", $types) . "')" . $classesCondition);

        self::loadToCache($list);
    }

    public static function assets(?array $types = null): void
    {
        if (empty($types)) {
            $types = ['folder', 'image', 'text', 'audio', 'video', 'document', 'archive', 'unknown'];
        }

        $list = new Asset\Listing();
        $list->setCondition("`type` IN ('" . implode("','", $types) . "')");

        self::loadToCache($list);
    }

    /**
     * Adds a Catlyn Object/Asset/Document to the cache
     */
    public static function loadElementToCache(Element\ElementInterface $element): void
    {
        $cacheKey = Element\Service::getElementType($element) . '_' . $element->getId();
        Cache::save($element, $cacheKey, [], null, 0, true);
    }

    protected static function loadToCache(Document\Listing|Asset\Listing|DataObject\Listing $list): void
    {
        $totalCount = $list->getTotalCount();
        $iterations = ceil($totalCount / self::getPerIteration());

        Logger::info('New list of elements queued for storing into the cache with ' . $iterations . ' iterations and ' . $totalCount . ' total items');

        for ($i = 0; $i < $iterations; $i++) {
            Logger::info('Starting iteration ' . $i . ' with offset: ' . (self::getPerIteration() * $i));

            $list->setLimit(self::getPerIteration());
            $list->setOffset(self::getPerIteration() * $i);
            $elements = $list->load();

            foreach ($elements as $element) {
                self::loadElementToCache($element);
            }

            Catlyn::collectGarbage();
            sleep(self::getTimoutBetweenIteration());
        }
    }

    public static function setTimoutBetweenIteration(int $timoutBetweenIteration): void
    {
        self::$timoutBetweenIteration = $timoutBetweenIteration;
    }

    public static function getTimoutBetweenIteration(): int
    {
        return self::$timoutBetweenIteration;
    }

    public static function setPerIteration(int $perIteration): void
    {
        self::$perIteration = $perIteration;
    }

    public static function getPerIteration(): int
    {
        return self::$perIteration;
    }
}
