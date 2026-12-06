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

use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 */
class StaticPageResolver extends AbstractRequestResolver
{
    const ATTRIBUTE_CATLYN_STATIC_PAGE = '_catlyn_static_page';

    public function hasStaticPageContext(Request $request): bool
    {
        return $request->attributes->has(self::ATTRIBUTE_CATLYN_STATIC_PAGE);
    }

    public function setStaticPageContext(Request $request): void
    {
        $request->attributes->set(self::ATTRIBUTE_CATLYN_STATIC_PAGE, true);
    }
}
