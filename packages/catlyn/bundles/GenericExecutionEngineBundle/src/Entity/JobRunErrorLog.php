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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\HasLifecycleCallbacks;
use Doctrine\ORM\Mapping\Table;

/**
 * @internal
 */
#[Entity]
#[Table(name: 'generic_execution_engine_error_log')]
#[HasLifecycleCallbacks]
class JobRunErrorLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(type: 'integer')]
    private int $jobRunId;

    #[ORM\Column(type: 'integer')]
    private int $stepNumber;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $elementId;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $errorMessage;

    public function __construct(
        int $jobRunId,
        int $stepNumber,
        ?int $elementId = null,
        ?string $errorMessage = null
    ) {
        $this->jobRunId = $jobRunId;
        $this->stepNumber = $stepNumber;
        $this->elementId = $elementId;
        $this->errorMessage = $errorMessage;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getJobRunId(): int
    {
        return $this->jobRunId;
    }

    public function getElementId(): ?int
    {
        return $this->elementId;
    }

    public function getStepNumber(): ?int
    {
        return $this->stepNumber;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}
