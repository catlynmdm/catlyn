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

namespace Catlyn\Routing;

use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Data\UrlSlug;
use Catlyn\Model\Site;
use Symfony\Cmf\Component\Routing\RouteObjectInterface;
use Symfony\Component\Routing\Route;

/**
 * @internal
 */
final class DataObjectRoute extends Route implements RouteObjectInterface
{
    protected ?Concrete $object = null;

    protected ?UrlSlug $slug = null;

    protected ?Site $site = null;

    public function getObject(): ?Concrete
    {
        return $this->object;
    }

    /**
     * @return $this
     */
    public function setObject(Concrete $object): static
    {
        $this->object = $object;

        return $this;
    }

    public function getSlug(): ?UrlSlug
    {
        return $this->slug;
    }

    /**
     * @return $this
     */
    public function setSlug(UrlSlug $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    /**
     * @return $this
     */
    public function setSite(?Site $site): static
    {
        $this->site = $site;

        return $this;
    }

    public function getContent(): ?object
    {
        return null;
    }

    public function getRouteKey(): ?string
    {
        if ($this->object) {
            return sprintf('data_object_%d_%d_%s', $this->object->getId(), $this->site?->getId(), $this->getPath());
        }

        return null;
    }
}
