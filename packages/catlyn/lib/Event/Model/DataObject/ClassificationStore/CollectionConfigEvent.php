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

namespace Catlyn\Event\Model\DataObject\ClassificationStore;

use Catlyn\Model\DataObject\Classificationstore\CollectionConfig;
use Symfony\Contracts\EventDispatcher\Event;

class CollectionConfigEvent extends Event
{
    protected CollectionConfig $collectionConfig;

    /**
     * DocumentEvent constructor.
     *
     */
    public function __construct(CollectionConfig $collectionConfig)
    {
        $this->collectionConfig = $collectionConfig;
    }

    public function getCollectionConfig(): CollectionConfig
    {
        return $this->collectionConfig;
    }

    public function setCollectionConfig(CollectionConfig $collectionConfig): void
    {
        $this->collectionConfig = $collectionConfig;
    }
}
