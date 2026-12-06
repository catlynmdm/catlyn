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

namespace Catlyn\Image;

trigger_deprecation('catlyn/catlyn', '11.2', 'The "%s" class is deprecated, use "%s" instead.', Chromium::class, HtmlToImage::class);

if (!class_exists(Chromium::class, false)) {
    class_alias(HtmlToImage::class, Chromium::class);
}

if (false) {
    /**
     * @deprecated since Catlyn 11.2, use HtmlToImage instead
     */
    class Chromium extends HtmlToImage
    {
    }
}
