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

namespace Catlyn\Workflow;

use Catlyn\Workflow\EventSubscriber\ChangePublishedStateSubscriber;
use Catlyn\Workflow\Notes\NotesAwareInterface;
use Catlyn\Workflow\Notes\NotesAwareTrait;
use Catlyn\Workflow\Notification\NotificationInterface;
use Catlyn\Workflow\Notification\NotificationTrait;

class Transition extends \Symfony\Component\Workflow\Transition implements NotesAwareInterface, NotificationInterface
{
    use NotesAwareTrait;
    use NotificationTrait;

    public const UNSAVED_CHANGES_BEHAVIOUR_SAVE = 'save';

    public const UNSAVED_CHANGES_BEHAVIOUR_IGNORE = 'ignore';

    public const UNSAVED_CHANGES_BEHAVIOUR_WARN = 'warn';

    /**
     * @var array
     */
    private $options;

    /**
     * Transition constructor.
     *
     * @param string|string[] $froms
     * @param string|string[] $tos
     */
    public function __construct(string $name, $froms, $tos, array $options = [])
    {
        parent::__construct($name, $froms, $tos);
        $this->options = $options;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function getLabel(): string
    {
        return $this->options['label'] ?? $this->getName();
    }

    public function getIconClass(): string
    {
        return $this->options['iconClass'] ?? 'catlyn_icon_workflow_action';
    }

    /**
     * @return string|int|false
     */
    public function getObjectLayout(): bool|int|string
    {
        return ($this->options['objectLayout'] ?? false) ?: false;
    }

    public function getChangePublishedState(): string
    {
        return (string) ($this->options['changePublishedState'] ?? ChangePublishedStateSubscriber::NO_CHANGE);
    }
}
