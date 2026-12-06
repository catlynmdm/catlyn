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

namespace Catlyn\Model\Document\Editable;

use DOMElement;
use Catlyn;
use Catlyn\Model;
use Catlyn\Tool\DomCrawler;
use Catlyn\Tool\Text;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;

/**
 * @method \Catlyn\Model\Document\Editable\Dao getDao()
 */
class Wysiwyg extends Model\Document\Editable implements IdRewriterInterface, EditmodeDataInterface
{
    private static HtmlSanitizer $catlynWysiwygSanitizer;

    /**
     * Contains the text
     *
     * @internal
     */
    protected ?string $text = null;

    private static function getWysiwygSanitizer(): HtmlSanitizer
    {
        return self::$catlynWysiwygSanitizer ??= Catlyn::getContainer()->get(Text::CATLYN_WYSIWYG_SANITIZER_ID);
    }

    public function getType(): string
    {
        return 'wysiwyg';
    }

    public function getData(): mixed
    {
        return (string) $this->text;
    }

    public function getText(): string
    {
        return $this->getData();
    }

    public function getDataEditmode(): ?string
    {
        $document = $this->getDocument();

        return Text::wysiwygText($this->text, [
            'document' => $document,
            'context' => $this,
        ]);
    }

    public function frontend()
    {
        $document = $this->getDocument();

        return Text::wysiwygText($this->text, [
                'document' => $document,
                'context' => $this,
            ]);
    }

    public function setDataFromResource(mixed $data): static
    {
        $this->text = $data;

        return $this;
    }

    public function setDataFromEditmode(mixed $data): static
    {
        $this->text = $data;

        return $this;
    }

    public function isEmpty(): bool
    {
        return empty($this->text);
    }

    public function resolveDependencies(): array
    {
        return Text::getDependenciesOfWysiwygText($this->text);
    }

    public function getCacheTags(Model\Document\PageSnippet $ownerDocument, array $tags = []): array
    {
        return Text::getCacheTagsOfWysiwygText($this->text, $tags);
    }

    public function rewriteIds(array $idMapping): void
    {
        $html = new DomCrawler($this->text);

        $elements = $html->filter('a[catlyn_id], img[catlyn_id]');

        /** @var DOMElement $el */
        foreach ($elements as $el) {
            if ($el->hasAttribute('href') || $el->hasAttribute('src')) {
                $type = $el->getAttribute('catlyn_type');
                $id = (int)$el->getAttribute('catlyn_id');

                if ($idMapping[$type][$id] ?? false) {
                    $el->setAttribute('catlyn_id', strtr($el->getAttribute('catlyn_id'), $idMapping[$type]));
                }
            }
        }

        $this->text = $html->html();

        $html->clear();
        unset($html);
    }

    public function save(): void
    {
        if (is_string($this->text)) {
            $helper = self::getWysiwygSanitizer();
            $this->text = $helper->sanitizeFor('body', $this->text);
        }
        $this->getDao()->save();
    }
}
