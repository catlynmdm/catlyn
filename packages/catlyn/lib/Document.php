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

namespace Catlyn;

use Exception;

/**
 * @internal
 */
class Document
{
    /**
     * Singleton for Catlyn\Document
     *
     *
     *
     * @throws Exception
     */
    public static function getInstance(?string $adapter = null): ?Document\Adapter
    {
        try {
            if ($adapter) {
                $adapterClass = '\\Catlyn\\Document\\Adapter\\' . $adapter;
                if (Tool::classExists($adapterClass)) {
                    return new $adapterClass();
                } else {
                    throw new Exception('document-transcode adapter `' . $adapter . '´ does not exist.');
                }
            } else {
                if ($adapter = self::getDefaultAdapter()) {
                    return $adapter;
                }
            }
        } catch (Exception $e) {
            Logger::crit('Unable to load document adapter: ' . $e->getMessage());

            throw $e;
        }

        return null;
    }

    /**
     * Checks if adapter is available.
     *
     */
    public static function isAvailable(): bool
    {
        if (self::getDefaultAdapter()) {
            return true;
        }

        return false;
    }

    /**
     * Checks if a file type is supported by the adapter.
     *
     *
     */
    public static function isFileTypeSupported(string $filetype): bool
    {
        if ($adapter = self::getDefaultAdapter()) {
            return $adapter->isFileTypeSupported($filetype);
        }

        return false;
    }

    /**
     * Returns adapter class if exists or false if doesn't exist
     *
     */
    public static function getDefaultAdapter(): ?Document\Adapter
    {
        $adapters = ['Gotenberg', 'LibreOffice', 'Ghostscript'];

        foreach ($adapters as $adapter) {
            $adapterClass = '\\Catlyn\\Document\\Adapter\\' . $adapter;
            if (Tool::classExists($adapterClass)) {
                try {
                    $adapter = new $adapterClass();
                    if ($adapter->isAvailable()) {
                        return $adapter;
                    }
                } catch (Exception $e) {
                    Logger::warning((string) $e);
                }
            }
        }

        return null;
    }
}
