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

namespace Catlyn\Event\Workflow;

use Catlyn\Event\Traits\ArgumentsAwareTrait;
use Catlyn\Workflow\GlobalAction;
use Symfony\Component\Workflow\WorkflowInterface;
use Symfony\Contracts\EventDispatcher\Event;

class GlobalActionEvent extends Event
{
    use ArgumentsAwareTrait;

    protected WorkflowInterface $workflow;

    protected mixed $subject = null;

    protected GlobalAction $globalAction;

    /**
     * DocumentEvent constructor.
     *
     */
    public function __construct(
        WorkflowInterface $workflow,
        mixed $subject,
        GlobalAction $globalAction,
        array $arguments = [])
    {
        $this->workflow = $workflow;
        $this->subject = $subject;
        $this->globalAction = $globalAction;
        $this->arguments = $arguments;
    }

    public function getWorkflow(): WorkflowInterface
    {
        return $this->workflow;
    }

    public function getSubject(): mixed
    {
        return $this->subject;
    }

    public function getGlobalAction(): GlobalAction
    {
        return $this->globalAction;
    }
}
