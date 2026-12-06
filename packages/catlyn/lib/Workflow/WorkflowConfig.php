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

namespace Catlyn\Workflow;

class WorkflowConfig
{
    private string $name;

    private array $workflowConfigArray;

    public function __construct(string $name, array $workflowConfigArray)
    {
        $this->name = $name;
        $this->workflowConfigArray = $workflowConfigArray;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->workflowConfigArray['label'] ?? $this->name;
    }

    public function getPriority(): int
    {
        return $this->workflowConfigArray['priority'];
    }

    public function getType(): string
    {
        return $this->workflowConfigArray['type'];
    }

    public function getWorkflowConfigArray(): array
    {
        return $this->workflowConfigArray;
    }
}
