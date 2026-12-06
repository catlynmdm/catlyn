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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\Model;

use Catlyn\Bundle\GenericExecutionEngineBundle\Utils\Enums\SelectionProcessingMode;

final class JobStep implements JobStepInterface
{
    public function __construct(
        private readonly string $name,
        private readonly string $messageFQCN,
        private readonly string $condition,
        private readonly array $config,
        private readonly SelectionProcessingMode $selectionProcessingMode = SelectionProcessingMode::FOR_EACH
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getMessageFQCN(): string
    {
        return $this->messageFQCN;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getCondition(): string
    {
        return $this->condition;
    }

    public function getSelectionProcessingMode(): SelectionProcessingMode
    {
        return $this->selectionProcessingMode;
    }
}
