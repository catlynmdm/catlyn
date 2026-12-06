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

use Exception;
use Catlyn\Document;
use Catlyn\Twig\Extension\Templating\CatlynUrl;
use Catlyn\Video;
use Symfony\Component\Mime\MimeTypes;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

/**
 * @internal
 */
class HelpersExtension extends AbstractExtension
{
    private CatlynUrl $catlynUrlHelper;

    public function __construct(CatlynUrl $catlynUrlHelper)
    {
        $this->catlynUrlHelper = $catlynUrlHelper;
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('basename', [$this, 'basenameFilter']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('catlyn_video_is_available', [Video::class, 'isAvailable']),
            new TwigFunction('catlyn_document_is_available', [Document::class, 'isAvailable']),
            new TwigFunction('catlyn_file_exists', function ($file) {
                return is_file($file);
            }),
            new TwigFunction('catlyn_file_extension', [$this, 'getFileExtension']),
            new TwigFunction('catlyn_image_version_preview', [$this, 'getImageVersionPreview']),
            new TwigFunction('catlyn_asset_version_preview', [$this, 'getAssetVersionPreview']),
            new TwigFunction('catlyn_breach_attack_random_content', [$this, 'breachAttackRandomContent'], [
                'is_safe' => ['html'],
            ]),
            new TwigFunction('catlyn_url', $this->catlynUrlHelper, [
                'name' => 'catlyn_url',
                'is_safe' => null,
            ]),
        ];
    }

    public function getTests(): array
    {
        return [
            new TwigTest('instanceof', function ($object, $class) {
                return $object instanceof $class;
            }),
        ];
    }

    public function basenameFilter(string $value, string $suffix = ''): string
    {
        return basename($value, $suffix);
    }

    /**
     *
     *
     * @throws Exception
     */
    public function getImageVersionPreview(string $file): string
    {
        $thumbnail = CATLYN_SYSTEM_TEMP_DIRECTORY . '/image-version-preview-' . uniqid() . '.png';
        $convert = \Catlyn\Image::getInstance();
        $convert->load($file);
        $convert->contain(500, 500);
        $convert->save($thumbnail, 'png');

        $dataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($thumbnail));
        unlink($thumbnail);
        unlink($file);

        return $dataUri;
    }

    /**
     * @throws Exception
     */
    public function getAssetVersionPreview(string $file): string
    {
        $dataUri = 'data:'.MimeTypes::getDefault()->guessMimeType($file).';base64,'.base64_encode(file_get_contents($file));
        unlink($file);

        return $dataUri;
    }

    /**
     *
     * @throws Exception
     */
    public function breachAttackRandomContent(): string
    {
        $length = 50;
        $randomData = random_bytes($length);

        return '<!--'
            . substr(
                base64_encode($randomData),
                0,
                ord($randomData[$length - 1]) % 32
            )
            . '-->';
    }

    public function getFileExtension(string $fileName): string
    {
        return pathinfo($fileName, PATHINFO_EXTENSION);
    }
}
