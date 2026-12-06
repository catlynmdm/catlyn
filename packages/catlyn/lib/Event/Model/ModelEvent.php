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

namespace Catlyn\Event\Model;

use Catlyn\Event\Traits\ArgumentsAwareTrait;
use Catlyn\Model\ModelInterface;
use Symfony\Contracts\EventDispatcher\Event;

class ModelEvent extends Event implements ModelEventInterface
{
    use ArgumentsAwareTrait;

    protected ModelInterface $modelInterface;

    public function __construct(ModelInterface $model, array $arguments = [])
    {
        $this->modelInterface = $model;
        $this->arguments = $arguments;
    }

    public function getModel(): ModelInterface
    {
        return $this->modelInterface;
    }

    public function setModel(ModelInterface $model): void
    {
        $this->modelInterface = $model;
    }
}
