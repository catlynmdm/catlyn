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

namespace Catlyn\Twig\Extension;

use Catlyn\Model\Asset;
use Twig\Extension\AbstractExtension;
use Twig\TwigTest;

/**
 * @internal
 */
class AssetHelperExtensions extends AbstractExtension
{
    public function getTests(): array
    {
        return [
            new TwigTest('catlyn_asset', static function ($object) {
                return $object instanceof Asset;
            }),
            new TwigTest('catlyn_asset_archive', static function ($object) {
                return $object instanceof Asset\Archive;
            }),
            new TwigTest('catlyn_asset_audio', static function ($object) {
                return $object instanceof Asset\Audio;
            }),
            new TwigTest('catlyn_asset_document', static function ($object) {
                return $object instanceof Asset\Document;
            }),
            new TwigTest('catlyn_asset_folder', static function ($object) {
                return $object instanceof Asset\Folder;
            }),
            new TwigTest('catlyn_asset_image', static function ($object) {
                return $object instanceof Asset\Image;
            }),
            new TwigTest('catlyn_asset_text', static function ($object) {
                return $object instanceof Asset\Text;
            }),
            new TwigTest('catlyn_asset_unknown', static function ($object) {
                return $object instanceof Asset\Unknown;
            }),
            new TwigTest('catlyn_asset_video', static function ($object) {
                return $object instanceof Asset\Video;
            }),
        ];
    }
}
