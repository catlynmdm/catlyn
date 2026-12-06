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

namespace Catlyn\Twig\Options;

use Twig\Error\SyntaxError;
use Twig\Parser;
use Twig\Token;
use Twig\TokenStream;

/**
 * @internal
 */
trait HasBlockOptionsTrait
{
    /**
     * @throws SyntaxError
     */
    private function getBlockOptions(TokenStream $stream, Parser $parser): BlockOptions
    {
        $options = new BlockOptions();

        while ($stream->test(Token::NAME_TYPE)) {
            $name = $stream->getCurrent()->getValue();
            $stream->next();

            $argsNode = $valueNode = $parser->parseExpression();

            if ($argsNode->hasAttribute('arguments')) {
                $valueNode = $argsNode->getNode('0');
            }

            $value = $valueNode->getAttribute('value');

            switch ($name) {
                case 'limit':
                    $options->setLimit((int) $value);

                    break;
                case 'reload':
                    $options->setReload((bool) $value);

                    break;
                case 'default':
                    $options->setDefault((int) $value);

                    break;
                case 'class':
                    $options->setClass($value);

                    break;
                default:
                    break;
            }
        }

        return $options;
    }
}
