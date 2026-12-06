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

namespace Catlyn\Model\Element;

use Catlyn\Model;

/**
 * @method void delete()
 * @method \Catlyn\Model\Element\WorkflowState\Dao getDao()
 * @method void save()
 */
class WorkflowState extends Model\AbstractModel
{
    protected int $cid;

    protected string $ctype;

    protected string $workflow;

    protected string $place;

    public static function getByPrimary(int $cid, string $ctype, string $workflow): ?WorkflowState
    {
        try {
            $workflowState = new self();
            $workflowState->getDao()->getByPrimary($cid, $ctype, $workflow);

            return $workflowState;
        } catch (Model\Exception\NotFoundException $e) {
            return null;
        }
    }

    public function getCid(): int
    {
        return $this->cid;
    }

    /**
     * @return $this
     */
    public function setCid(int $cid): static
    {
        $this->cid = $cid;

        return $this;
    }

    public function getCtype(): string
    {
        return $this->ctype;
    }

    /**
     * @return $this
     */
    public function setCtype(string $ctype): static
    {
        $this->ctype = $ctype;

        return $this;
    }

    public function getPlace(): string
    {
        return $this->place;
    }

    /**
     * @return $this
     */
    public function setPlace(string $place): static
    {
        $this->place = $place;

        return $this;
    }

    public function getWorkflow(): string
    {
        return $this->workflow;
    }

    /**
     * @return $this
     */
    public function setWorkflow(string $workflow): static
    {
        $this->workflow = $workflow;

        return $this;
    }
}
