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
use Generator;
use Catlyn\Model\Document\Editable\BlockInterface;
use Catlyn\Model\Document\PageSnippet;
use Catlyn\Templating\Renderer\EditableRenderer;
use Catlyn\Twig\TokenParser\BlockParser;
use Catlyn\Twig\TokenParser\ManualBlockParser;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class DocumentEditableExtension extends AbstractExtension
{
    protected EditableRenderer $editableRenderer;

    public function __construct(EditableRenderer $editableRenderer)
    {
        $this->editableRenderer = $editableRenderer;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('catlyn_*', [$this, 'renderEditable'], [
                'needs_context' => true,
                'is_safe' => ['html'],
            ]),
            new TwigFunction('catlyn_iterate_block', [$this, 'getBlockIterator']),
        ];

        // @phpstan-ignore-next-line those are just for auto-complete, not nice, but works ;-)
        new TwigFunction('catlyn_area');
        new TwigFunction('catlyn_areablock');
        new TwigFunction('catlyn_block');
        new TwigFunction('catlyn_checkbox');
        new TwigFunction('catlyn_date');
        new TwigFunction('catlyn_embed');
        new TwigFunction('catlyn_image');
        new TwigFunction('catlyn_input');
        new TwigFunction('catlyn_link');
        new TwigFunction('catlyn_multiselect');
        new TwigFunction('catlyn_numeric');
        new TwigFunction('catlyn_pdf');
        new TwigFunction('catlyn_relation');
        new TwigFunction('catlyn_relations');
        new TwigFunction('catlyn_renderlet');
        new TwigFunction('catlyn_scheduledblock');
        new TwigFunction('catlyn_select');
        new TwigFunction('catlyn_snippet');
        new TwigFunction('catlyn_table');
        new TwigFunction('catlyn_textarea');
        new TwigFunction('catlyn_video');
        new TwigFunction('catlyn_wysiwyg');
    }

    /**
     * @internal
     *
     * @throws Exception
     */
    public function renderEditable(array $context, string $type, string $name, array $options = []): string|\Catlyn\Model\Document\Editable\EditableInterface
    {
        $document = $context['document'] ?? null;
        if (!($document instanceof PageSnippet)) {
            return '';
        }
        $editmode = $context['editmode'] ?? false;

        return $this->editableRenderer->render($document, $type, $name, $options, $editmode);
    }

    /**
     * Returns an iterator which can be used instead of while($block->loop())
     *
     * @internal
     *
     *
     */
    public function getBlockIterator(BlockInterface $block): Generator
    {
        return $block->getIterator();
    }

    public function getTokenParsers(): array
    {
        return [
            new BlockParser(),
            new ManualBlockParser(),
        ];
    }
}
