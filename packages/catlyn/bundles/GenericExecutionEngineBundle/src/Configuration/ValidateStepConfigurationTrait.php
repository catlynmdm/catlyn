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

use Exception;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @internal
 */
trait ValidateStepConfigurationTrait
{
    protected OptionsResolver $stepConfiguration;

    public function configurationIsValid(array $config): bool
    {
        try {
            $this->resolveStepConfiguration($config);
        } catch (Exception) {
            return false;
        }

        return true;
    }

    protected function configureStep(): void
    {
        // not configured should be configured in the usage.
    }

    /**
     * @throws Exception
     */
    private function resolveStepConfiguration(array $config): array
    {
        return $this->stepConfiguration->resolve($config);
    }
}
