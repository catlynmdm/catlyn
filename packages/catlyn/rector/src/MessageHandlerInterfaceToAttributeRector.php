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

namespace Catlyn\Rector;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Class_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Symfony 7 removed MessageHandlerInterface: a message handler is marked with #[AsMessageHandler].
 */
final class MessageHandlerInterfaceToAttributeRector extends AbstractRector
{
    private const string INTERFACE = 'Symfony\Component\Messenger\Handler\MessageHandlerInterface';

    private const string ATTRIBUTE = 'Symfony\Component\Messenger\Attribute\AsMessageHandler';

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Replace "implements MessageHandlerInterface" with #[AsMessageHandler]', [
            new CodeSample(
                <<<'CODE_SAMPLE'
class SyncHandler implements MessageHandlerInterface
{
}
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
#[\Symfony\Component\Messenger\Attribute\AsMessageHandler]
class SyncHandler
{
}
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $found = false;
        foreach ($node->implements as $key => $interface) {
            if ($this->isName($interface, self::INTERFACE)) {
                unset($node->implements[$key]);
                $found = true;
            }
        }
        if (!$found) {
            return null;
        }
        $node->implements = array_values($node->implements);
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($this->isName($attribute->name, self::ATTRIBUTE)) {
                    return $node;
                }
            }
        }
        $node->attrGroups[] = new AttributeGroup([new Attribute(new FullyQualified(self::ATTRIBUTE))]);

        return $node;
    }
}
