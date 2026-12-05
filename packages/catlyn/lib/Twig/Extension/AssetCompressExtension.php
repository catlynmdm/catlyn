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

namespace Catlyn\Twig\Extension;

use Catlyn\Twig\TokenParser\AssetCompressParser;
use Twig\Extension\AbstractExtension;

/**
 * @internal
 */
class AssetCompressExtension extends AbstractExtension
{
    public function getTokenParsers(): array
    {
        return [
            new AssetCompressParser(),
        ];
    }
}
