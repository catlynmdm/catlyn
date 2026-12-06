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

interface JobStepInterface
{
    public function getName(): string;

    public function getMessageFQCN(): string;

    public function getConfig(): array;

    public function getCondition(): string;

    public function getSelectionProcessingMode(): SelectionProcessingMode;
}
