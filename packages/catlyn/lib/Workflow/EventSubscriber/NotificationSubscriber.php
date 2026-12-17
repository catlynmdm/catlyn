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
use Catlyn\Model\Element\ElementInterface;
use Catlyn\Model\Element\Service;
use Catlyn\Model\Notification\Service\NotificationService;
use Catlyn\Model\User;
use Catlyn\Workflow;
use Catlyn\Workflow\Notification\NotificationEmailService;
use Catlyn\Workflow\Transition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\CompletedEvent;
use Symfony\Component\Workflow\Event\Event;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
class NotificationSubscriber implements EventSubscriberInterface
{
    const MAIL_TYPE_TEMPLATE = 'template';

    const MAIL_TYPE_DOCUMENT = 'catlyn_document';

    const NOTIFICATION_CHANNEL_MAIL = 'mail';

    const NOTIFICATION_CHANNEL_CATLYN_NOTIFICATION = 'catlyn_notification';

    const DEFAULT_MAIL_TEMPLATE_PATH = '@CatlynCore/Workflow/NotificationEmail/notificationEmail.html.twig';

    protected NotificationEmailService $mailService;

    protected Workflow\Notification\CatlynNotificationService $catlynNotificationService;

    protected TranslatorInterface $translator;

    protected bool $enabled = true;

    protected Workflow\ExpressionService $expressionService;

    protected Workflow\Manager $workflowManager;

    protected NotificationService $notificationService;

    public function __construct(NotificationEmailService $mailService, Workflow\Notification\CatlynNotificationService $catlynNotificationService, TranslatorInterface $translator, Workflow\ExpressionService $expressionService, Workflow\Manager $workflowManager, NotificationService $notificationService)
    {
        $this->mailService = $mailService;
        $this->catlynNotificationService = $catlynNotificationService;
        $this->translator = $translator;
        $this->expressionService = $expressionService;
        $this->workflowManager = $workflowManager;
        $this->notificationService = $notificationService;
    }

    public function onWorkflowCompleted(CompletedEvent $event): void
    {
        if (!$this->checkEvent($event)) {
            return;
        }

        /** @var ElementInterface $subject */
        $subject = $event->getSubject();
        /** @var Transition $transition */
        $transition = $event->getTransition();
        $workflow = $this->workflowManager->getWorkflowByName($event->getWorkflowName());

        $notificationSettings = $transition->getNotificationSettings();
        foreach ($notificationSettings as $notificationSetting) {
            $condition = $notificationSetting['condition'] ?? null;

            if (empty($condition) || $this->expressionService->evaluateExpression($workflow, $subject, $condition)) {
                $notifyUsers = $notificationSetting['notifyUsers'] ?? [];
                $notifyRoles = $notificationSetting['notifyRoles'] ?? [];

                if (in_array(self::NOTIFICATION_CHANNEL_MAIL, $notificationSetting['channelType'])) {
                    $this->handleNotifyPostWorkflowEmail($transition, $workflow, $subject, $notificationSetting['mailType'], $notificationSetting['mailPath'], $notifyUsers, $notifyRoles);
                }

                if (in_array(self::NOTIFICATION_CHANNEL_CATLYN_NOTIFICATION, $notificationSetting['channelType'])) {
                    $this->handleNotifyPostWorkflowCatlynNotification($transition, $workflow, $subject, $notifyUsers, $notifyRoles);
                }
            }
        }

        $this->handleAssignmentNotification($transition, $workflow, $subject, $event->getContext());
    }

    /**
     * Resolves a dynamic assignee from the transition's additionalData and notifies that user.
     *
     * Transition config:
     *   options:
     *     assignmentNotification:
     *       assigneeField: assignee   # key under additionalData['additional']
     *       titleKey: workflow_assignment_notification_subject  # optional translation key
     *       messageKey: workflow_assignment_notification_text   # optional translation key
     */
    private function handleAssignmentNotification(Transition $transition, \Symfony\Component\Workflow\Workflow $workflow, ElementInterface $subject, array $context): void
    {
        $options = $transition->getOptions();
        $settings = $options['assignmentNotification'] ?? null;
        if (!is_array($settings)) {
            return;
        }

        $field = $settings['assigneeField'] ?? 'assignee';
        $assigneeRef = $context['additional'][$field] ?? null;
        if (empty($assigneeRef)) {
            return;
        }

        $assignee = $this->resolveUser($assigneeRef);
        if (!$assignee instanceof User) {
            return;
        }

        $language = $assignee->getLanguage() ?: 'en';
        $subjectType = ($subject instanceof Concrete ? $subject->getClassName() : Service::getElementType($subject));
        $titleKey = $settings['titleKey'] ?? 'workflow_assignment_notification_subject';
        $messageKey = $settings['messageKey'] ?? 'workflow_assignment_notification_text';

        $title = $this->translator->trans($titleKey, [
            $this->translator->trans($transition->getLabel(), [], 'admin', $language),
            $subjectType . ' ' . $subject->getFullPath(),
        ], 'admin', $language);
        $message = $this->translator->trans($messageKey, [
            $this->translator->trans($transition->getLabel(), [], 'admin', $language),
            $subjectType . ' ' . $subject->getFullPath(),
            $subject->getId(),
            $this->translator->trans($workflow->getName(), [], 'admin', $language),
        ], 'admin', $language);

        $this->notificationService->sendToUser($assignee->getId(), 0, $title, $message, $subject);
    }

    private function resolveUser(int|string $ref): ?User
    {
        if (is_int($ref) || ctype_digit((string) $ref)) {
            $user = User::getById((int) $ref);
        } else {
            $user = User::getByName((string) $ref);
        }

        return $user instanceof User ? $user : null;
    }

    private function handleNotifyPostWorkflowEmail(Transition $transition, \Symfony\Component\Workflow\Workflow $workflow, ElementInterface $subject, string $mailType, string $mailPath, array $notifyUsers, array $notifyRoles): void
    {
        //notify users
        $subjectType = ($subject instanceof Concrete ? $subject->getClassName() : Service::getElementType($subject));

        $this->mailService->sendWorkflowEmailNotification(
            $notifyUsers,
            $notifyRoles,
            $workflow,
            $subjectType,
            $subject,
            $transition->getLabel(),
            $mailType,
            $mailPath
        );
    }

    private function handleNotifyPostWorkflowCatlynNotification(Transition $transition, \Symfony\Component\Workflow\Workflow $workflow, ElementInterface $subject, array $notifyUsers, array $notifyRoles): void
    {
        $subjectType = ($subject instanceof Concrete ? $subject->getClassName() : Service::getElementType($subject));
        $this->catlynNotificationService->sendCatlynNotification(
            $notifyUsers,
            $notifyRoles,
            $workflow,
            $subjectType,
            $subject,
            $transition->getLabel()
        );
    }

    /**
     * check's if the event subscriber should be executed
     */
    private function checkEvent(Event $event): bool
    {
        return $this->isEnabled()
            && $event->getTransition() instanceof Transition
            && $event->getSubject() instanceof ElementInterface;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'workflow.completed' => ['onWorkflowCompleted', 0],
        ];
    }
}
