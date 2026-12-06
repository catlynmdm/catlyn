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

namespace Catlyn\Tool;

use Symfony\Component\DomCrawler\Crawler;

/**
 * @internal
 */
class DomCrawler extends Crawler
{
    public const FRAGMENT_WRAPPER_TAG = 'catlyn-fragment-wrapper';

    private bool $wrappedHtmlFragment = false;

    public function __construct($node = null, ?string $uri = null, ?string $baseHref = null)
    {
        if (is_string($node)) {
            // check if given node is an HTML fragment, if so wrap it in a custom tag, otherwise
            // DomDocument wraps standalone text-nodes (without a parent node) into <p> tags
            if (!preg_match('@</(body|html)>@i', $node)) {
                $node = sprintf('<!doctype html><html><%s>%s</%s></html>', self::FRAGMENT_WRAPPER_TAG, $node, self::FRAGMENT_WRAPPER_TAG);
                $this->wrappedHtmlFragment = true;
            }
        }

        parent::__construct($node, $uri, $baseHref);
    }

    public function html(?string $default = null): string
    {
        if ($this->wrappedHtmlFragment) {
            $html = $this->filter(self::FRAGMENT_WRAPPER_TAG)->html();
        } else {
            $html = parent::html($default);
        }

        return $html;
    }
}
