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

namespace Catlyn\Workflow\Notes;

/**
 * @method string getLabel()
 *
 * @property array $options
 */
trait NotesAwareTrait
{
    protected ?CustomHtmlServiceInterface $customHtmlService = null;

    public function getNotes(): ?array
    {
        if ($this->getNotesCommentEnabled() || $this->getCustomHtmlService()) {
            return $this->options['notes'];
        }

        return null;
    }

    public function getNotesCommentRequired(): bool
    {
        return isset($this->options['notes']['commentRequired']) && $this->options['notes']['commentRequired'];
    }

    public function getNotesCommentEnabled(): bool
    {
        return isset($this->options['notes']['commentEnabled']) && $this->options['notes']['commentEnabled'];
    }

    public function getNotesCommentSetterFn(): ?string
    {
        return $this->options['notes']['commentSetterFn'] ?? null;
    }

    public function getNotesType(): string
    {
        return $this->options['notes']['type'] ?? 'Status update';
    }

    public function getNotesTitle(): string
    {
        return $this->options['notes']['title'] ?? $this->getLabel();
    }

    public function getNotesAdditionalFields(): array
    {
        return $this->options['notes']['additionalFields'] ?? [];
    }

    /**
     * Inject service via compiler pass.
     *
     */
    public function setCustomHtmlService(CustomHtmlServiceInterface $customHtmlService): void
    {
        if ($customHtmlService instanceof AbstractCustomHtmlService) {
            if ($this->getName() == $customHtmlService->getTransitionName()) {
                $this->customHtmlService = $customHtmlService;
            } elseif ($this->getName() == $customHtmlService->getActionName()) {
                $this->customHtmlService = $customHtmlService;
            }
        }
    }

    public function getCustomHtmlService(): ?CustomHtmlServiceInterface
    {
        return $this->customHtmlService;
    }
}
