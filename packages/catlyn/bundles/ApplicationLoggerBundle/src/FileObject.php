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

namespace Catlyn\Bundle\ApplicationLoggerBundle;

use const CATLYN_PROJECT_ROOT;
use League\Flysystem\FilesystemException;
use League\Flysystem\UnableToWriteFile;
use Catlyn\Logger;
use Catlyn\Tool\Storage;

final class FileObject
{
    protected ?string $filename = null;

    protected string $data;

    public function __construct(string $data, ?string $filename = null)
    {
        $this->data = $data;
        $this->filename = $filename;

        if (!$this->filename) {
            $this->filename = date('/Y/m/d/') . uniqid('fileobject_', true);
        }
        $storage = Storage::get('application_log');

        try {
            $storage->write($this->filename, $this->data);
        } catch (FilesystemException | UnableToWriteFile) {
            Logger::warn('Application Logger could not write File Object:'.$this->filename);
        }
    }

    public function getSystemPath(): ?string
    {
        return $this->filename;
    }

    public function getFilename(): string
    {
        return preg_replace('/^'.preg_quote(CATLYN_PROJECT_ROOT, '/').'/', '', $this->filename);
    }

    public function getData(): string
    {
        return $this->data;
    }

    public function __toString(): string
    {
        return $this->getFilename();
    }
}
