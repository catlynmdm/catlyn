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

namespace Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\Factory;

use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\OperatorInterface;
use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\WorkflowState;
use Catlyn\Workflow\Place\StatusInfo;

/**
 * @internal
 */
final class WorkflowStateFactory implements OperatorFactoryInterface
{
    private StatusInfo $workflowStatusInfo;

    public function __construct(StatusInfo $workflowStatusInfo)
    {
        $this->workflowStatusInfo = $workflowStatusInfo;
    }

    public function build(\stdClass $configElement, array $context = []): OperatorInterface
    {
        $operator = new WorkflowState($configElement, $context);
        $operator->setWorkflowStatusInfo($this->workflowStatusInfo);

        return $operator;
    }
}
