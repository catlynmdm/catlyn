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

use Catlyn\Tool\DeviceDetector;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class CatlynToolExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('catlyn_supported_locales', [\Catlyn\Tool::class, 'getSupportedLocales']),
            new TwigFunction('catlyn_device', [DeviceDetector::class, 'getInstance'], ['is_safe' => ['html']]),
        ];
    }
}
