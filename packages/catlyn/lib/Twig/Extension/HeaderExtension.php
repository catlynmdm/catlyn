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
