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
