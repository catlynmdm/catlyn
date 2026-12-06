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

namespace Catlyn\Twig\TokenParser;

use Catlyn\Twig\Node\BlockNode;
use Catlyn\Twig\Options\HasBlockOptionsTrait;
use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * @internal
 */
final class BlockParser extends AbstractTokenParser
{
    use HasBlockOptionsTrait;

    public function parse(Token $token): Node
    {
        $lineno = $token->getLine();

        $stream = $this->parser->getStream();
        $blockName = $stream->expect(Token::STRING_TYPE, null, 'Please specify a block name')->getValue();

        $options = $this->getBlockOptions($stream, $this->parser);
        $options->setManual(false);

        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse([$this, 'decideCatlynBlockEnd'], true);
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return new BlockNode($blockName, $options, $body, $lineno, $this->getTag());
    }

    public function decideCatlynBlockEnd(Token $token): bool
    {
        return $token->test('endcatlynblock');
    }

    public function getTag(): string
    {
        return 'catlynblock';
    }
}
