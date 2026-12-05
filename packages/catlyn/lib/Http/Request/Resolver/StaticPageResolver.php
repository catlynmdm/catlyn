<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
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
