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

namespace Catlyn\Model\Asset\Video;

use Catlyn\Model\Asset\Thumbnail\ThumbnailInterface;
use Catlyn\Model\Asset\Thumbnail\ThumbnailMediaInterface;
use Catlyn\Model\Asset\Thumbnail\ThumbnailPathInterface;

interface ImageThumbnailInterface extends ThumbnailInterface, ThumbnailPathInterface, ThumbnailMediaInterface
{
}
