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

namespace Catlyn\Model\Document\Editable\Area;

abstract class AbstractArea
{
    /**
     * @internal
     *
     */
    protected array $config;

    /**
     * @internal
     *
     */
    protected Info $brick;

    /**
     * @internal
     *
     */
    protected array $params = [];

    public function setConfig(array $config): static
    {
        $this->config = $config;

        return $this;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getParam(string $key): mixed
    {
        if (array_key_exists($key, $this->params)) {
            return $this->params[$key];
        }

        return null;
    }

    public function getAllParams(): array
    {
        return $this->params;
    }

    public function addParam(string $key, mixed $value): void
    {
        $this->params[$key] = $value;
    }

    public function setParams(array $params): static
    {
        $this->params = $params;

        return $this;
    }

    public function setBrick(Info $brick): static
    {
        $this->brick = $brick;

        return $this;
    }

    public function getBrick(): Info
    {
        return $this->brick;
    }
}
