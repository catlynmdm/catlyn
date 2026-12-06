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

namespace Catlyn\Model\Asset\Image;

use Catlyn\Model\Asset\Thumbnail\ThumbnailInterface as BaseThumbnailInterface;
use Catlyn\Model\Asset\Thumbnail\ThumbnailMediaInterface;

interface ThumbnailInterface extends BaseThumbnailInterface, ThumbnailMediaInterface
{
    public function getPath(array $args = []): string;

    /**
     * Get generated HTML for displaying the thumbnail image in a HTML document.
     *
     * @param array $options Custom configuration
     */
    public function getHtml(array $options = []): string;

    public function getImageTag(array $options = [], array $removeAttributes = []): string;
}
