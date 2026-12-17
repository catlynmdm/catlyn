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

namespace Catlyn\Model\Workflow;

use Catlyn\Model\AbstractModel;
use Catlyn\Model\Workflow\TransitionLog\Dao;

/**
 * @method Dao getDao()
 */
class TransitionLog extends AbstractModel
{
    protected ?int $id = null;

    protected string $elementType = '';

    protected int $elementId = 0;

    protected string $workflowName = '';

    protected ?string $transitionName = null;

    protected ?string $fromPlace = null;

    protected ?string $toPlace = null;

    protected ?int $userId = null;

    protected ?int $assigneeId = null;

    protected ?string $note = null;

    protected ?string $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getElementType(): string
    {
        return $this->elementType;
    }

    public function setElementType(string $elementType): static
    {
        $this->elementType = $elementType;

        return $this;
    }

    public function getElementId(): int
    {
        return $this->elementId;
    }

    public function setElementId(int $elementId): static
    {
        $this->elementId = $elementId;

        return $this;
    }

    public function getWorkflowName(): string
    {
        return $this->workflowName;
    }

    public function setWorkflowName(string $workflowName): static
    {
        $this->workflowName = $workflowName;

        return $this;
    }

    public function getTransitionName(): ?string
    {
        return $this->transitionName;
    }

    public function setTransitionName(?string $transitionName): static
    {
        $this->transitionName = $transitionName;

        return $this;
    }

    public function getFromPlace(): ?string
    {
        return $this->fromPlace;
    }

    public function setFromPlace(?string $fromPlace): static
    {
        $this->fromPlace = $fromPlace;

        return $this;
    }

    public function getToPlace(): ?string
    {
        return $this->toPlace;
    }

    public function setToPlace(?string $toPlace): static
    {
        $this->toPlace = $toPlace;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(?int $userId): static
    {
        $this->userId = $userId;

        return $this;
    }

    public function getAssigneeId(): ?int
    {
        return $this->assigneeId;
    }

    public function setAssigneeId(?int $assigneeId): static
    {
        $this->assigneeId = $assigneeId;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function save(): void
    {
        $this->getDao()->save();
    }
}
