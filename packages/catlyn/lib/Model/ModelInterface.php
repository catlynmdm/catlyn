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

namespace Catlyn\Model;

use Exception;
use Catlyn\Model\Dao\DaoInterface;

interface ModelInterface
{
    public function getDao(): DaoInterface;

    public function setDao(Dao\AbstractDao $dao): static;

    /**
     * @throws Exception
     */
    public function initDao(?string $key = null, bool $forceDetection = false): void;

    public function setValues(array $data = []): static;

    public function setValue(string $key, mixed $value, bool $ignoreEmptyValues = false): static;
}
