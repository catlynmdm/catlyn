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

namespace Catlyn\Model\Asset\WebDAV;

use Exception;
use Catlyn\Logger;
use Catlyn\Model\Asset;
use Catlyn\Model\Element;
use Sabre\DAV;

/**
 * @internal
 */
class Tree extends DAV\Tree
{
    /**
     * Moves a file/directory
     *
     * Renaming in the same folder needs "rename" on the source. Moving to another folder needs
     * "settings" on the source and "create" on the target folder. Overwriting an existing asset
     * needs "publish" on the target and "delete" on the source. Restoring an asset deleted in this
     * WebDAV session (editors save by delete + move) needs "create" on the folder and "delete" on
     * the source.
     *
     * @param string $sourcePath
     * @param string $destinationPath
     *
     * @throws DAV\Exception\NotAuthenticated
     * @throws DAV\Exception\Forbidden
     * @throws DAV\Exception\NotFound
     */
    public function move($sourcePath, $destinationPath): void
    {
        $user = \Catlyn\Tool\Admin::getCurrentUser();
        if (!$user) {
            throw new DAV\Exception\NotAuthenticated();
        }

        $nameParts = explode('/', $sourcePath);
        $nameParts[count($nameParts) - 1] = Element\Service::getValidKey($nameParts[count($nameParts) - 1], 'asset');
        $sourcePath = implode('/', $nameParts);

        $nameParts = explode('/', $destinationPath);
        $nameParts[count($nameParts) - 1] = Element\Service::getValidKey($nameParts[count($nameParts) - 1], 'asset');
        $destinationPath = implode('/', $nameParts);

        $sourceAsset = Asset::getByPath('/' . $sourcePath);
        if (!$sourceAsset instanceof Asset || $sourceAsset->getId() === 1) {
            throw new DAV\Exception\NotFound('Source not found: ' . $sourcePath);
        }

        if (!$sourceAsset->isAllowed('view', $user)) {
            throw new DAV\Exception\NotFound('Source not found: ' . $sourcePath);
        }

        if ($sourceAsset->isLocked()) {
            throw new DAV\Exception\Forbidden('The asset is locked');
        }

        if (dirname($sourcePath) == dirname($destinationPath)) {
            $asset = Asset::getByPath('/' . $destinationPath);

            if ($asset instanceof Asset) {
                // the destination exists and is overwritten with the data of the source
                if (!$asset->isAllowed('publish', $user) || !$sourceAsset->isAllowed('delete', $user)) {
                    throw new DAV\Exception\Forbidden('Missing "publish" permission on the target or "delete" permission on the source');
                }
                if ($asset->isLocked()) {
                    throw new DAV\Exception\Forbidden('The target asset is locked');
                }
            } else {
                // see: Asset\WebDAV\File::delete() why this is necessary
                $log = Asset\WebDAV\Service::getDeleteLog();
                if (array_key_exists('/' .$destinationPath, $log)) {
                    $parent = $sourceAsset->getParent();
                    if (!$parent instanceof Asset || !$parent->isAllowed('create', $user) || !$sourceAsset->isAllowed('delete', $user)) {
                        throw new DAV\Exception\Forbidden('Missing "create" permission on the folder or "delete" permission on the source');
                    }

                    $asset = \Catlyn\Tool\Serialize::unserializeTrusted($log['/' .$destinationPath]['data']);
                    if (!$asset instanceof Asset) {
                        $asset = null;
                    }
                }
            }

            if ($asset instanceof Asset) {
                $asset->setData($sourceAsset->getData());
            } else {
                if (!$sourceAsset->isAllowed('rename', $user)) {
                    throw new DAV\Exception\Forbidden('Missing "rename" permission');
                }
                $asset = $sourceAsset;
            }

            $asset->setFilename(basename($destinationPath));
        } else {
            $targetFolder = dirname($destinationPath);
            $parent = in_array($targetFolder, ['.', '/', ''], true) ? Asset::getById(1) : Asset::getByPath('/' . $targetFolder);
            if (!$parent instanceof Asset\Folder) {
                throw new DAV\Exception\NotFound('Target folder not found: ' . dirname($destinationPath));
            }

            if (!$sourceAsset->isAllowed('settings', $user) || !$parent->isAllowed('create', $user)) {
                throw new DAV\Exception\Forbidden('Missing "settings" permission on the source or "create" permission on the target folder');
            }

            $asset = $sourceAsset;
            $asset->setPath($parent->getRealFullPath() . '/');
            $asset->setParentId($parent->getId());
        }

        try {
            if ($asset !== $sourceAsset) {
                $sourceAsset->delete();
            }

            $asset->setUserModification($user->getId());
            $asset->save();
        } catch (Exception $e) {
            Logger::error((string) $e);
        }
    }
}
