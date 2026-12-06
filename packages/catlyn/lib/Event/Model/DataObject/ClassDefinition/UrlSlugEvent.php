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

namespace Catlyn\Event\Model\DataObject\ClassDefinition;

use Catlyn\Model\DataObject\ClassDefinition\Data\UrlSlug;
use Symfony\Contracts\EventDispatcher\Event;

class UrlSlugEvent extends Event
{
    protected ?UrlSlug $urlSlug;

    protected array $data;

    public function __construct(?UrlSlug $urlSlug, array $data)
    {
        $this->urlSlug = $urlSlug;
        $this->data = $data;
    }

    public function getUrlSlug(): ?UrlSlug
    {
        return $this->urlSlug;
    }

    public function getData(): array
    {
        return $this->data;
    }
}
