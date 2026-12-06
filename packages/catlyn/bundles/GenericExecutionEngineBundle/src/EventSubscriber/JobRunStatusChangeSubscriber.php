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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\EventSubscriber;

use Doctrine\ORM\Event\PreUpdateEventArgs;
use Catlyn\Bundle\GenericExecutionEngineBundle\Entity\JobRun;
use Catlyn\Bundle\GenericExecutionEngineBundle\Event\JobRunStateChangedEvent;
use Catlyn\Bundle\GenericExecutionEngineBundle\Repository\JobRunRepositoryInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @internal
 */
final class JobRunStatusChangeSubscriber
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly JobRunRepositoryInterface $jobRunRepository
    ) {

    }

    private const STATE_FIELD = 'state';

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$entity instanceof JobRun) {
            return;
        }

        if ($args->hasChangedField(self::STATE_FIELD)) {
            $oldStatus = $args->getOldValue(self::STATE_FIELD);
            $newStatus = $args->getNewValue(self::STATE_FIELD);

            if ($oldStatus !== $newStatus) {
                $jobRun = $this->jobRunRepository->getJobRunById($entity->getId());
                $jobName = $jobRun->getJob()?->getName();
                $event = new JobRunStateChangedEvent(
                    jobRunId: $entity->getId(),
                    jobName: $jobName,
                    jobRunOwnerId: $jobRun->getOwnerId(),
                    oldState: $oldStatus,
                    newState: $newStatus
                );
                $this->eventDispatcher->dispatch($event);
            }
        }
    }
}
