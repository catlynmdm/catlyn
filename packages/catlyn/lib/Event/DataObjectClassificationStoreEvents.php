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

namespace Catlyn\Event;

final class DataObjectClassificationStoreEvents
{
    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\CollectionConfigEvent")
     *
     * @var string
     */
    const COLLECTION_CONFIG_PRE_ADD = 'catlyn.dataobject.classificationstore.collectionConfig.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\CollectionConfigEvent")
     *
     * @var string
     */
    const COLLECTION_CONFIG_POST_ADD = 'catlyn.dataobject.classificationstore.collectionConfig.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\CollectionConfigEvent")
     *
     * @var string
     */
    const COLLECTION_CONFIG_PRE_UPDATE = 'catlyn.dataobject.classificationstore.collectionConfig.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\CollectionConfigEvent")
     *
     * @var string
     */
    const COLLECTION_CONFIG_POST_UPDATE = 'catlyn.dataobject.classificationstore.collectionConfig.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\CollectionConfigEvent")
     *
     * @var string
     */
    const COLLECTION_CONFIG_PRE_DELETE = 'catlyn.dataobject.classificationstore.collectionConfig.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\CollectionConfigEvent")
     *
     * @var string
     */
    const COLLECTION_CONFIG_POST_DELETE = 'catlyn.dataobject.classificationstore.collectionConfig.postDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\GroupConfigEvent")
     *
     * @var string
     */
    const GROUP_CONFIG_PRE_ADD = 'catlyn.dataobject.classificationstore.groupConfig.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\GroupConfigEvent")
     *
     * @var string
     */
    const GROUP_CONFIG_POST_ADD = 'catlyn.dataobject.classificationstore.groupConfig.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\GroupConfigEvent")
     *
     * @var string
     */
    const GROUP_CONFIG_PRE_UPDATE = 'catlyn.dataobject.classificationstore.groupConfig.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\GroupConfigEvent")
     *
     * @var string
     */
    const GROUP_CONFIG_POST_UPDATE = 'catlyn.dataobject.classificationstore.groupConfig.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\GroupConfigEvent")
     *
     * @var string
     */
    const GROUP_CONFIG_PRE_DELETE = 'catlyn.dataobject.classificationstore.groupConfig.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\GroupConfigEvent")
     *
     * @var string
     */
    const GROUP_CONFIG_POST_DELETE = 'catlyn.dataobject.classificationstore.groupConfig.postDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\KeyConfigEvent")
     *
     * @var string
     */
    const KEY_CONFIG_PRE_ADD = 'catlyn.dataobject.classificationstore.keyConfig.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\KeyConfigEvent")
     *
     * @var string
     */
    const KEY_CONFIG_POST_ADD = 'catlyn.dataobject.classificationstore.keyConfig.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\KeyConfigEvent")
     *
     * @var string
     */
    const KEY_CONFIG_PRE_UPDATE = 'catlyn.dataobject.classificationstore.keyConfig.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\KeyConfigEvent")
     *
     * @var string
     */
    const KEY_CONFIG_POST_UPDATE = 'catlyn.dataobject.classificationstore.keyConfig.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\KeyConfigEvent")
     *
     * @var string
     */
    const KEY_CONFIG_PRE_DELETE = 'catlyn.dataobject.classificationstore.keyConfig.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\KeyConfigEvent")
     *
     * @var string
     */
    const KEY_CONFIG_POST_DELETE = 'catlyn.dataobject.classificationstore.keyConfig.postDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\StoreConfigEvent")
     *
     * @var string
     */
    const STORE_CONFIG_PRE_ADD = 'catlyn.dataobject.classificationstore.storeConfig.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\StoreConfigEvent")
     *
     * @var string
     */
    const STORE_CONFIG_POST_ADD = 'catlyn.dataobject.classificationstore.storeConfig.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\StoreConfigEvent")
     *
     * @var string
     */
    const STORE_CONFIG_PRE_UPDATE = 'catlyn.dataobject.classificationstore.storeConfig.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\StoreConfigEvent")
     *
     * @var string
     */
    const STORE_CONFIG_POST_UPDATE = 'catlyn.dataobject.classificationstore.storeConfig.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\StoreConfigEvent")
     *
     * @var string
     */
    const STORE_CONFIG_PRE_DELETE = 'catlyn.dataobject.classificationstore.storeConfig.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassificationStore\StoreConfigEvent")
     *
     * @var string
     */
    const STORE_CONFIG_POST_DELETE = 'catlyn.dataobject.classificationstore.storeConfig.postDelete';
}
