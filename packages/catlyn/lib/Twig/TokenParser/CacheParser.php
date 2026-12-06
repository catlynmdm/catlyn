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

use Countable;
use LogicException;
use Catlyn\Twig\Node\CacheNode;
use Catlyn\ValueObject\Collection\ArrayOfStrings;
use Twig\Error\SyntaxError;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;
use Twig\TokenStream;
use ValueError;
use function count;
use function in_array;
use function is_int;
use function is_null;
use function sprintf;

/**
 * @internal
 */
class CacheParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $lineno = $token->getLine();

        $stream = $this->parser->getStream();
        $key = $stream->expect(Token::STRING_TYPE, null, 'Please specify a cache key')->getValue();

        $expressionParser = $this->parser->getExpressionParser();

        $ttl = null;
        $tags = [];
        $force = false;
        while ($stream->test(Token::NAME_TYPE)) {
            $k = $stream->getCurrent()->getValue();
            $stream->next();

            $args = $expressionParser->parseArguments();
            $this->validateModifier($args, $k, $stream);
            $node = $args->getNode('0');

            switch ($k) {
                case 'ttl':
                    $ttl = $node->getAttribute('value');
                    if (!is_int($ttl) && ! is_null($ttl)) {
                        $this->throwSyntaxError(
                            'The "ttl" modifier requires an integer or null.',
                            $stream
                        );
                    }

                    break;

                case 'tags':
                    try {
                        $tags = $this->getArrayValue($node);
                        $tags = new ArrayOfStrings($tags);
                        $tags = $tags->getValue();
                    } catch (ValueError|LogicException $e) {
                        $this->throwSyntaxError(
                            'The "tags" modifier requires a string or an array of strings.',
                            $stream
                        );
                    }

                    break;

                case 'force':
                    $force = (bool) $node->getAttribute('value');

                    break;
            }
        }

        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse([$this, 'decideCacheEnd'], true);
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return new CacheNode($key, $ttl, $tags, $force, $body, $lineno, $this->getTag());
    }

    public function decideCacheEnd(Token $token): bool
    {
        return $token->test('endcatlyncache');
    }

    public function getTag(): string
    {
        return 'catlyncache';
    }

    private function getArrayValue(Node $node): array
    {
        if ($node instanceof ArrayExpression) {
            $tags = $node->getKeyValuePairs();

            return array_map(static fn ($pair) => $pair['value']->getAttribute('value'), $tags);
        }

        return [$node->getAttribute('value')];
    }

    /**
     * @throws SyntaxError
     */
    private function validateModifier(Countable $args, string $modifierName, TokenStream $stream): void
    {
        if (!in_array($modifierName, ['ttl', 'tags', 'force'], true)) {
            $this->throwSyntaxError(sprintf('Unknown "%s" configuration.', $modifierName), $stream);
        }

        if (count($args) !== 1) {
            $this->throwSyntaxError(
                sprintf('The "%s" modifier takes exactly one argument (%d given).', $modifierName, count($args)),
                $stream
            );
        }
    }

    /**
     * @throws SyntaxError
     */
    private function throwSyntaxError(string $message, TokenStream $stream): void
    {
        throw new SyntaxError($message, $stream->getCurrent()->getLine(), $stream->getSourceContext());
    }
}
