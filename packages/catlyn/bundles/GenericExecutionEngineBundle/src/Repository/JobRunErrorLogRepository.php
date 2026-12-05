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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Catlyn\Bundle\GenericExecutionEngineBundle\Entity\JobRun;
use Catlyn\Bundle\GenericExecutionEngineBundle\Entity\JobRunErrorLog;

final class JobRunErrorLogRepository implements JobRunErrorLogRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $catlynEntityManager,
    ) {
    }

    public function createFromJobRun(
        JobRun $jobRun,
        ?int $elementId = null,
        ?string $message = null
    ): void {
        $jobRunErrorLog = new JobRunErrorLog(
            $jobRun->getId(),
            $jobRun->getCurrentStep(),
            $elementId,
            $message
        );

        $this->catlynEntityManager->persist($jobRunErrorLog);
        $this->catlynEntityManager->flush();
    }

    public function update(JobRunErrorLog $jobRunErrorLog): void
    {
        $this->catlynEntityManager->persist($jobRunErrorLog);
        $this->catlynEntityManager->flush();
    }

    /**
     * @return JobRunErrorLog[]
     */
    public function getLogsByJobRunId(
        int $jobRunId,
        int $step = null,
        array $orderBy = [],
        int $limit = 100,
        int $offset = 0
    ): array {
        $criteria = ['jobRunId' => $jobRunId];
        if ($step !== null && $step >= 0) {
            $criteria['step'] = $step;
        }

        return $this->getLogRepository()->findBy(
            $criteria,
            $orderBy,
            $limit,
            $offset
        );
    }

    public function getTotalCount(): int
    {
        return $this->getLogRepository()->count([]);
    }

    public function getTotalCountByJobRunId(int $jobRunId): int
    {
        return $this->getLogRepository()->count(['jobRunId' => $jobRunId]);
    }

    private function getLogRepository(): EntityRepository
    {
        return $this->catlynEntityManager->getRepository(JobRunErrorLog::class);
    }
}
