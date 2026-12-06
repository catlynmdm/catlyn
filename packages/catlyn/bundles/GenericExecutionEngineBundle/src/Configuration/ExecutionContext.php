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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\Configuration;

use Catlyn\Bundle\GenericExecutionEngineBundle\Exception\ExecutionContextNotDefinedException;

/**
 * @internal
 */
final class ExecutionContext implements ExecutionContextInterface
{
    public function __construct(
        private readonly array $contexts
    ) {
    }

    public function getTranslationDomain(string $context): string
    {
        $this->validateContext($context);

        return $this->contexts[$context]['translations_domain'];
    }

    public function getErrorHandlingFromContext(string $context): ?string
    {
        $this->validateContext($context);

        return $this->contexts[$context]['error_handling'] ?? null;
    }

    private function validateContext(string $context): void
    {
        if (!isset($this->contexts[$context])) {
            throw new ExecutionContextNotDefinedException(
                sprintf('Execution context "%s" is not defined.', $context)
            );
        }
    }
}
