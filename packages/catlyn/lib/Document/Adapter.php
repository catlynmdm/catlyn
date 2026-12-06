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

namespace Catlyn\Document;

use Exception;
use Catlyn\Model\Asset;

/**
 * @internal
 */
abstract class Adapter
{
    protected ?Asset\Document $asset = null;

    protected array $tmpFiles = [];

    protected function removeTmpFiles(): void
    {
        // remove tmp files
        if (!empty($this->tmpFiles)) {
            foreach ($this->tmpFiles as $tmpFile) {
                if (file_exists($tmpFile)) {
                    unlink($tmpFile);
                }
            }
        }
    }

    public function __destruct()
    {
        $this->removeTmpFiles();
    }

    abstract public function load(Asset\Document $asset): static;

    abstract public function saveImage(string $imageTargetPath, int $page = 1, int $resolution = 200): bool;

    /**
     * @return resource
     *
     * @throws Exception
     */
    abstract public function getPdf(?Asset\Document $asset = null);

    abstract public function isFileTypeSupported(string $fileType): bool;

    /**
     * @throws Exception
     */
    abstract public function getPageCount(): int;

    abstract public function getText(?int $page = null, ?Asset\Document $asset = null): mixed;
}
