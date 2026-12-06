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

namespace Catlyn\Workflow\EventSubscriber;

use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\Document;
use Catlyn\Workflow\Transition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\Event;

/**
 * @internal
 */
class ChangePublishedStateSubscriber implements EventSubscriberInterface
{
    const NO_CHANGE = 'no_change';

    const FORCE_PUBLISHED = 'force_published';

    const FORCE_UNPUBLISHED = 'force_unpublished';

    const SAVE_VERSION = 'save_version';

    public function onWorkflowCompleted(Event $event): void
    {
        if (!$this->checkEvent($event)) {
            return;
        }

        /** @var Transition $transition */
        $transition = $event->getTransition();

        /** @var Document|Concrete $subject */
        $subject = $event->getSubject();

        $changePublishedState = $transition->getChangePublishedState();

        if ($changePublishedState === self::FORCE_UNPUBLISHED) {
            $subject->setPublished(false);
        } elseif ($changePublishedState === self::FORCE_PUBLISHED) {
            $subject->setPublished(true);
        }
    }

    /**
     * check's if the event subscriber should be executed
     */
    private function checkEvent(Event $event): bool
    {
        return $event->getTransition() instanceof Transition
            && ($event->getSubject() instanceof Concrete || $event->getSubject() instanceof Document);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'workflow.completed' => 'onWorkflowCompleted',
        ];
    }
}
