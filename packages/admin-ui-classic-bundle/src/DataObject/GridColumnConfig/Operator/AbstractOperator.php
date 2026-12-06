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

namespace Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator;

use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\ConfigElementInterface;
use Catlyn\Tool;

abstract class AbstractOperator implements OperatorInterface
{
    protected string $label;

    protected array $context = [];

    /**
     * @var ConfigElementInterface[]
     */
    protected array $children;

    public function __construct(\stdClass $config, array $context = [])
    {
        $this->label = $config->label;
        $this->children = $config->children;
        $this->context = $context;
    }

    /**
     * @return ConfigElementInterface[]
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    public function expandLocales(): bool
    {
        return false;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function setContext(array $context): void
    {
        $this->context = $context;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    /**
     * @return string[]
     */
    public function getValidLanguages(): array
    {
        return Tool::getValidLanguages();
    }

    public function getRenderer(): ?string
    {
        return null;
    }
}
