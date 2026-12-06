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

namespace Catlyn\Http\Request\Resolver;

use Catlyn\Model\Site;
use Symfony\Component\HttpFoundation\Request;

class SiteResolver extends AbstractRequestResolver
{
    const ATTRIBUTE_SITE = '_site';

    const ATTRIBUTE_SITE_PATH = '_site_path';

    public function setSite(Request $request, Site $site): void
    {
        $request->attributes->set(static::ATTRIBUTE_SITE, $site);
    }

    public function getSite(?Request $request = null): ?Site
    {
        if (null === $request) {
            $request = $this->getCurrentRequest();
        }

        return $request->attributes->get(static::ATTRIBUTE_SITE);
    }

    public function setSitePath(Request $request, string $path): void
    {
        $request->attributes->set(static::ATTRIBUTE_SITE_PATH, $path);
    }

    public function getSitePath(?Request $request = null): ?string
    {
        if (null === $request) {
            $request = $this->getCurrentRequest();
        }

        return $request->attributes->get(static::ATTRIBUTE_SITE_PATH);
    }

    public function isSiteRequest(?Request $request = null): bool
    {
        $site = $this->getSite($request);

        return null !== $site && $site instanceof Site;
    }
}
