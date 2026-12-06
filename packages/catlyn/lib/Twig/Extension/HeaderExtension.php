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

use Catlyn\Twig\Extension\Templating\HeadLink;
use Catlyn\Twig\Extension\Templating\HeadMeta;
use Catlyn\Twig\Extension\Templating\HeadScript;
use Catlyn\Twig\Extension\Templating\HeadStyle;
use Catlyn\Twig\Extension\Templating\HeadTitle;
use Catlyn\Twig\Extension\Templating\InlineScript;
use Catlyn\Twig\Extension\Templating\Placeholder;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class HeaderExtension extends AbstractExtension
{
    private HeadLink $headLink;

    private HeadMeta $headMeta;

    private HeadScript $headScript;

    private HeadStyle $headStyle;

    private HeadTitle $headTitle;

    private InlineScript $inlineScript;

    private Placeholder $placeholder;

    public function __construct(HeadLink $headLink, HeadMeta $headMeta, HeadScript $headScript, HeadStyle $headStyle, HeadTitle $headTitle, InlineScript $inlineScript, Placeholder $placeholder)
    {
        $this->headLink = $headLink;
        $this->headMeta = $headMeta;
        $this->headScript = $headScript;
        $this->headStyle = $headStyle;
        $this->headTitle = $headTitle;
        $this->inlineScript = $inlineScript;
        $this->placeholder = $placeholder;
    }

    public function getFunctions(): array
    {
        $options = [
            'is_safe' => ['html'],
        ];

        // as runtime extension classes are invokable, we can pass them directly as callable
        return [
            new TwigFunction('catlyn_head_link', $this->headLink, $options),
            new TwigFunction('catlyn_head_meta', $this->headMeta, $options),
            new TwigFunction('catlyn_head_script', $this->headScript, $options),
            new TwigFunction('catlyn_head_style', $this->headStyle, $options),
            new TwigFunction('catlyn_head_title', $this->headTitle, $options),
            new TwigFunction('catlyn_inline_script', $this->inlineScript, $options),
            new TwigFunction('catlyn_placeholder', $this->placeholder, $options),
        ];
    }
}
