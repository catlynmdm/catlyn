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

use Masterminds\HTML5;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Symfony 7.4 parses HTML with PHP's native parser on PHP 8.4+, which writes
 * content back differently (entities, implied <head>, boolean attributes).
 * This class keeps the Symfony 6.4 parsing so stored content doesn't change.
 * The parsing code is adapted from symfony/dom-crawler 6.4 (MIT, see NOTICE.md).
 *
 * @internal
 */
class DomCrawler extends Crawler
{
    public const FRAGMENT_WRAPPER_TAG = 'catlyn-fragment-wrapper';

    private bool $wrappedHtmlFragment = false;

    private static ?HTML5 $html5 = null;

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

    public function addHtmlContent(string $content, string $charset = 'UTF-8'): void
    {
        $this->addDocument(self::isHtml5($content) ? self::parseHtml5($content, $charset) : self::parseXhtml($content, $charset));
    }

    public function html(?string $default = null): string
    {
        if ($this->wrappedHtmlFragment) {
            return $this->filter(self::FRAGMENT_WRAPPER_TAG)->html();
        }

        if (!$this->count()) {
            if (null !== $default) {
                return $default;
            }

            throw new \InvalidArgumentException('The current node list is empty.');
        }

        $node = $this->getNode(0);
        $owner = $node->ownerDocument;
        $writer = '<!DOCTYPE html>' === $owner->saveXML($owner->childNodes[0]) ? self::html5() : $owner;

        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $writer->saveHTML($child);
        }

        return $html;
    }

    private static function html5(): HTML5
    {
        return self::$html5 ??= new HTML5(['disable_html_ns' => true]);
    }

    private static function isHtml5(string $content): bool
    {
        $pos = stripos($content, '<!doctype html>');
        if (false === $pos) {
            return false;
        }

        $header = substr($content, 0, $pos);

        return '' === $header || 1 === preg_match('/^\x{FEFF}?\s*(<!--[^>]*?-->\s*)*$/u', $header);
    }

    private static function parseHtml5(string $content, string $charset): \DOMDocument
    {
        try {
            $supported = '' === @mb_convert_encoding('', $charset, 'UTF-8');
        } catch (\Throwable) {
            $supported = false;
        }

        if (!$supported) {
            $content = self::toHtmlEntities($content, $charset);
            $charset = 'UTF-8';
        }

        return self::html5()->parse($content, ['encoding' => $charset]);
    }

    private static function parseXhtml(string $content, string $charset): \DOMDocument
    {
        if ('UTF-8' === $charset && preg_match('//u', $content)) {
            $content = '<?xml encoding="UTF-8">' . $content;
        } else {
            $content = self::toHtmlEntities($content, $charset);
        }

        $internalErrors = libxml_use_internal_errors(true);

        $dom = new \DOMDocument('1.0', $charset);
        $dom->validateOnParse = true;

        if ('' !== trim($content)) {
            @$dom->loadHTML($content);
        }

        libxml_use_internal_errors($internalErrors);

        return $dom;
    }

    private static function toHtmlEntities(string $content, string $charset): string
    {
        set_error_handler(static fn () => throw new \Exception());

        try {
            return mb_encode_numericentity($content, [0x80, 0x10FFFF, 0, 0x1FFFFF], $charset);
        } catch (\Throwable) {
            try {
                $content = iconv($charset, 'UTF-8', $content);
                $content = mb_encode_numericentity($content, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
            } catch (\Throwable) {
            }

            return $content;
        } finally {
            restore_error_handler();
        }
    }
}
