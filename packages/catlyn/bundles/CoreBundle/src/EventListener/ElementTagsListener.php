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

namespace Catlyn\Bundle\CoreBundle\EventListener;

use Catlyn\Event\AssetEvents;
use Catlyn\Event\DataObjectEvents;
use Catlyn\Event\DocumentEvents;
use Catlyn\Event\Model\AssetEvent;
use Catlyn\Event\Model\ElementEventInterface;
use Catlyn\Model\Element\Service;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * @internal
 */
class ElementTagsListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            DataObjectEvents::POST_COPY => 'onPostCopy',
            DocumentEvents::POST_COPY => 'onPostCopy',
            AssetEvents::POST_COPY => 'onPostCopy',

            AssetEvents::POST_DELETE => ['onPostAssetDelete', -9999],
        ];
    }

    public function onPostCopy(ElementEventInterface $e): void
    {
        $elementType = Service::getElementType($e->getElement());
        $copiedElement = $e->getElement();
        /** @var \Catlyn\Model\Element\ElementInterface $baseElement */
        $baseElement = $e->getArgument('base_element');
        \Catlyn\Model\Element\Tag::setTagsForElement(
            $elementType,
            $copiedElement->getId(),
            \Catlyn\Model\Element\Tag::getTagsForElement($elementType, $baseElement->getId())
        );
    }

    public function onPostAssetDelete(AssetEvent $e): void
    {
        $asset = $e->getAsset();
        \Catlyn\Model\Element\Tag::setTagsForElement('asset', $asset->getId(), []);
    }
}
