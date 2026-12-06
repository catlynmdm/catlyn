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

namespace Catlyn\Messenger\Handler;

use Catlyn\Messenger\ElementDependenciesMessage;
use Catlyn\Model\DataObject\AbstractObject;
use Catlyn\Model\Dependency;
use Catlyn\Model\Document;
use Catlyn\Model\Element\AbstractElement;
use Catlyn\Model\Element\Service;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * @internal
 */
#[AsMessageHandler]
class ElementDependenciesHandler
{
    public function __construct(protected LoggerInterface $logger)
    {
    }

    public function __invoke(ElementDependenciesMessage $message): void
    {
        $element = Service::getElementById($message->getType(), $message->getId());
        if ($element instanceof AbstractElement) {
            $this->saveDependencies($element);
        }
    }

    private function saveDependencies(AbstractElement $element): void
    {
        $hideUnpublished = $this->showUnpublished($element);
        $getInheritedValues = AbstractObject::getGetInheritedValues();
        AbstractObject::setGetInheritedValues(false);

        $id = $element->getId();
        $type = Service::getElementType($element);

        $this->logger->debug(sprintf('Processing dependencies of %s with ID %s ', $type, $id));

        $d = new Dependency();
        $d->setSourceType($type);
        $d->setSourceId($id);

        foreach ($element->resolveDependencies() as $requirement) {
            if ($requirement['id'] == $id && $requirement['type'] == $type) {
                // dont't add a reference to yourself
                continue;
            }

            $d->addRequirement($requirement['id'], $requirement['type']);
        }
        $this->resetHideUnpublished($element, $hideUnpublished);
        AbstractObject::setGetInheritedValues($getInheritedValues);

        $d->save();

    }

    private function showUnpublished(AbstractElement $element): ?bool
    {
        $hideUnpublished = null;
        if ($element instanceof AbstractObject) {
            $hideUnpublished = AbstractObject::getHideUnpublished();
            AbstractObject::setHideUnpublished(false);
        } elseif ($element instanceof Document) {
            $hideUnpublished = Document::doHideUnpublished();
            Document::setHideUnpublished(false);
        }

        return $hideUnpublished;
    }

    private function resetHideUnpublished(AbstractElement $element, ?bool $hideUnpublished): void
    {
        if ($element instanceof AbstractObject) {
            AbstractObject::setHideUnpublished($hideUnpublished);
        } elseif ($element instanceof Document) {
            Document::setHideUnpublished($hideUnpublished);
        }
    }
}
