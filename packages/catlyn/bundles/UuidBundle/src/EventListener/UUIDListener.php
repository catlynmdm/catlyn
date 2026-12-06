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

namespace Catlyn\Bundle\UuidBundle\EventListener;

use Catlyn;
use Catlyn\Bundle\UuidBundle\Model\Tool\UUID;
use Catlyn\Bundle\UuidBundle\CatlynUuidBundle;
use Catlyn\Event\AssetEvents;
use Catlyn\Event\DataObjectClassDefinitionEvents;
use Catlyn\Event\DataObjectEvents;
use Catlyn\Event\DocumentEvents;
use Catlyn\Event\Model\DataObject\ClassDefinitionEvent;
use Catlyn\Event\Model\ElementEventInterface;
use Catlyn\Model\DataObject\ClassDefinitionInterface;
use Catlyn\Model\Element\ElementInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * @internal
 */
class UUIDListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            DataObjectEvents::POST_ADD => 'onPostAdd',
            DocumentEvents::POST_ADD => 'onPostAdd',
            AssetEvents::POST_ADD => 'onPostAdd',
            DataObjectClassDefinitionEvents::POST_ADD => 'onPostAdd',

            DataObjectEvents::POST_DELETE => 'onPostDelete',
            DocumentEvents::POST_DELETE => 'onPostDelete',
            AssetEvents::POST_DELETE => 'onPostDelete',
            DataObjectClassDefinitionEvents::POST_DELETE => 'onPostDelete',
        ];
    }

    public function onPostAdd(Event $e): void
    {
        if ($this->isEnabled()) {
            $element = $this->extractElement($e);

            if ($element) {
                UUID::create($element);
            }
        }
    }

    public function onPostDelete(Event $e): void
    {
        if ($this->isEnabled()) {
            $element = $this->extractElement($e);

            if ($element) {
                $uuidObject = UUID::getByItem($element);
                $uuidObject->delete();
            }
        }
    }

    protected function isEnabled(): bool
    {
        if (!CatlynUuidBundle::isInstalled()) {
            return false;
        }

        $config = Catlyn::getKernel()->getContainer()->getParameter('catlyn_uuid.instance_identifier');
        if (!empty($config)) {
            return true;
        }

        return false;
    }

    protected function extractElement(Event $event): ClassDefinitionInterface|ElementInterface|null
    {
        $element = null;

        if ($event instanceof ElementEventInterface) {
            $element = $event->getElement();
        }

        if ($event instanceof ClassDefinitionEvent) {
            $element = $event->getClassDefinition();
        }

        return $element;
    }
}
