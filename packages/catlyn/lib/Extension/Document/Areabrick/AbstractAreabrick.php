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

namespace Catlyn\Extension\Document\Areabrick;

use Catlyn\Extension\Document\Areabrick\Exception\ConfigurationException;
use Catlyn\Model\Document\Editable;
use Catlyn\Model\Document\Editable\Area\Info;
use Catlyn\Model\Document\PageSnippet;
use Catlyn\Templating\Renderer\EditableRenderer;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;

abstract class AbstractAreabrick implements AreabrickInterface, TemplateAreabrickInterface, ContainerAwareInterface
{
    use ContainerAwareTrait;

    protected EditableRenderer $editableRenderer;

    /**
     * Called in AreabrickPass
     *
     */
    public function setEditableRenderer(EditableRenderer $editableRenderer): void
    {
        $this->editableRenderer = $editableRenderer;
    }

    protected ?string $id = null;

    public function setId(string $id): void
    {
        // make sure ID is only set once
        if (null !== $this->id) {
            throw new ConfigurationException(sprintf(
                'Brick ID is immutable (trying to set ID %s for brick %s)',
                $id,
                $this->id
            ));
        }

        $this->id = $id;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->id ? ucfirst($this->id) : '';
    }

    public function getDescription(): string
    {
        return '';
    }

    public function getVersion(): string
    {
        return '';
    }

    public function getIcon(): ?string
    {
        return null;
    }

    public function hasTemplate(): bool
    {
        return true;
    }

    public function action(Info $info): ?\Symfony\Component\HttpFoundation\Response
    {
        // noop - implement as needed
        return null;
    }

    public function postRenderAction(Info $info): ?\Symfony\Component\HttpFoundation\Response
    {
        // noop - implement as needed
        return null;
    }

    public function getHtmlTagOpen(Info $info): string
    {
        return '<div class="catlyn_area_' . $info->getId() . ' catlyn_area_content '. $this->getOpenTagCssClass($info) .'">';
    }

    protected function getOpenTagCssClass(Info $info): ?string
    {
        return null;
    }

    public function getHtmlTagClose(Info $info): string
    {
        return '</div>';
    }

    protected function getDocumentEditable(PageSnippet $document, string $type, string $inputName, array $options = []): Editable\EditableInterface
    {
        return $this->editableRenderer->getEditable($document, $type, $inputName, $options);
    }

    public function needsReload(): bool
    {
        return false;
    }
}
