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

use Catlyn\Logger;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\Element\ElementInterface;
use Catlyn\Model\Element\Service;
use Catlyn\Model\User;
use Catlyn\Model\Workflow\TransitionLog;
use Catlyn\Security\User\TokenStorageUserResolver;
use Catlyn\Workflow\Transition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\CompletedEvent;

/**
 * Writes one row to catlyn_workflow_transition_log for every completed transition
 * whose subject is a data object, asset or document.
 *
 * @internal
 */
class TransitionLogSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly TokenStorageUserResolver $userResolver)
    {
    }

    public function onWorkflowCompleted(CompletedEvent $event): void
    {
        $subject = $event->getSubject();
        $transition = $event->getTransition();

        if (!$subject instanceof ElementInterface || !$transition instanceof Transition) {
            return;
        }

        try {
            $log = new TransitionLog();
            $log->setElementType($subject instanceof Concrete ? 'object' : Service::getElementType($subject));
            $log->setElementId((int) $subject->getId());
            $log->setWorkflowName((string) $event->getWorkflowName());
            $log->setTransitionName($transition->getName());
            $log->setFromPlace($this->firstPlace($transition->getFroms()));
            $log->setToPlace($this->firstPlace($transition->getTos()));

            $currentUser = $this->userResolver->getUser();
            if ($currentUser instanceof User) {
                $log->setUserId((int) $currentUser->getId());
            }

            $context = $event->getContext();
            $assigneeField = $transition->getOptions()['assignmentNotification']['assigneeField'] ?? 'assignee';
            $assigneeRef = $context['additional'][$assigneeField] ?? null;
            if (!empty($assigneeRef)) {
                $assignee = is_numeric($assigneeRef)
                    ? User::getById((int) $assigneeRef)
                    : User::getByName((string) $assigneeRef);
                if ($assignee instanceof User) {
                    $log->setAssigneeId((int) $assignee->getId());
                }
            }

            $note = $context['notes'] ?? null;
            if (is_string($note) && $note !== '') {
                $log->setNote($note);
            }

            $log->save();
        } catch (\Throwable $e) {
            Logger::warn('Failed to write workflow transition log: ' . $e->getMessage());
        }
    }

    /**
     * @param iterable<string> $places
     */
    private function firstPlace(iterable $places): ?string
    {
        foreach ($places as $place) {
            return (string) $place;
        }

        return null;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'workflow.completed' => ['onWorkflowCompleted', -100],
        ];
    }
}
