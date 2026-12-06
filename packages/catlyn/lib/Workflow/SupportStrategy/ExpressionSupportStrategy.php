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

namespace Catlyn\Workflow\SupportStrategy;

use Catlyn\Workflow\ExpressionService;
use Symfony\Component\Workflow\SupportStrategy\WorkflowSupportStrategyInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * @author Andreas Kleemann <akleemann@inviqa.com>
 */
class ExpressionSupportStrategy implements WorkflowSupportStrategyInterface
{
    private ExpressionService $expressionService;

    /**
     * @var string|string[]
     */
    private string|array $className;

    private string $expression;

    /**
     * ExpressionSupportStrategy constructor.
     *
     * @param string|string[] $className a FQCN
     */
    public function __construct(ExpressionService $expressionService, array|string $className, string $expression)
    {
        $this->expressionService = $expressionService;
        $this->className = $className;
        $this->expression = $expression;
    }

    public function supports(WorkflowInterface $workflow, object $subject): bool
    {
        if (!$this->supportsClass($subject)) {
            return false;
        }

        $ret = $this->expressionService->evaluateExpression($workflow, $subject, $this->expression);

        return filter_var($ret, FILTER_VALIDATE_BOOL) ? (bool)$ret : false;
    }

    private function supportsClass(object $subject): bool
    {
        if (is_string($this->className)) {
            return $subject instanceof $this->className;
        }

        foreach ($this->className as $className) {
            if ($subject instanceof $className) {
                return true;
            }
        }

        return false;
    }

    public function getClassName(): array|string
    {
        return $this->className;
    }
}
