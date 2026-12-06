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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\Grid;

use DateTimeInterface;
use Catlyn\Bundle\GenericExecutionEngineBundle\Configuration\ExecutionContextInterface;
use Catlyn\Bundle\GenericExecutionEngineBundle\CurrentMessage\CurrentMessageProviderInterface;
use Catlyn\Bundle\GenericExecutionEngineBundle\Entity\JobRun;
use Catlyn\Bundle\GenericExecutionEngineBundle\Model\JobRunStates;
use Catlyn\Bundle\GenericExecutionEngineBundle\Utils\ValueObjects\LogLine;
use Catlyn\Model\User;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final class JobRunGrid implements JobRunGridInterface
{
    public function __construct(
        private readonly CurrentMessageProviderInterface $currentMessageProvider,
        private readonly ExecutionContextInterface $executionContext,
        private readonly TranslatorInterface $translator
    ) {
    }

    public function convertJobRunToArray(JobRun $jobRun): array
    {
        $currentMessage = $this->currentMessageProvider->getMessageFromSerializedString(
            $jobRun->getCurrentMessage()
        );

        $domain = $this->executionContext->getTranslationDomain($jobRun->getExecutionContext());

        return [
            'id' => $jobRun->getId(),
            'job_name' => $this->translator->trans($jobRun->getJob()?->getName(), [], $domain),
            'started_at' => $jobRun->getCreationDate(),
            'last_update_at' => $jobRun->getModificationDate(),
            'owner' => $jobRun->getOwnerId() ? User::getById($jobRun->getOwnerId())?->getName() : null,
            'state' => $jobRun->getState()->value,
            'current_step' => $jobRun->getCurrentStep(),
            'current_message' => $currentMessage->getMessage(),
            'canCancel' => $jobRun->getState() === JobRunStates::RUNNING,
            'log' => array_map(
                static fn (LogLine $line) =>
                [
                    'logMessage' => $line->getLogLine(),
                    'createdAt' => $line->getCreatedAt()->format(DateTimeInterface::ATOM),
                ],
                $jobRun->getLogs()
            ),
        ];
    }
}
