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

namespace Catlyn\Model\DataObject\ClassDefinition\Data;

use Catlyn\Model\DataObject\Traits\DataHeightTrait;
use Catlyn\Model\DataObject\Traits\DataWidthTrait;

/**
 * @internal
 */
trait ImageTrait
{
    use DataWidthTrait;
    use DataHeightTrait;

    /**
     * @internal
     */
    public string $uploadPath;

    /**
     * @return $this
     */
    public function setUploadPath(string $uploadPath): static
    {
        $this->uploadPath = $uploadPath;

        return $this;
    }

    public function getUploadPath(): string
    {
        return $this->uploadPath;
    }
}
