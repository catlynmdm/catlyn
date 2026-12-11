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

namespace Catlyn\Model\DataObject\ClassDefinition\Layout;

use Catlyn;
use Catlyn\Logger;
use Catlyn\Model;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Twig\Sandbox\SandboxRenderer;
use Twig\Error\Error as TwigError;

class Text extends Model\DataObject\ClassDefinition\Layout implements Model\DataObject\ClassDefinition\Data\LayoutDefinitionEnrichmentInterface
{
    /**
     * Static type of this element
     *
     * @internal
     *
     */
    public string $fieldtype = 'text';

    /**
     * @internal
     *
     */
    public string $html = '';

    /**
     * @internal
     *
     */
    public string $renderingClass = '';

    /**
     * @internal
     *
     */
    public string $renderingData;

    /**
     * @internal
     *
     */
    public bool $border = false;

    public function getHtml(): string
    {
        return $this->html;
    }

    /**
     * @return $this
     */
    public function setHtml(string $html): static
    {
        $this->html = $html;

        return $this;
    }

    public function getRenderingClass(): string
    {
        return $this->renderingClass;
    }

    public function setRenderingClass(string $renderingClass): void
    {
        $this->renderingClass = $renderingClass;
    }

    public function getRenderingData(): string
    {
        return $this->renderingData;
    }

    public function setRenderingData(string $renderingData): void
    {
        $this->renderingData = $renderingData;
    }

    public function getBorder(): bool
    {
        return $this->border;
    }

    public function setBorder(bool $border): void
    {
        $this->border = $border;
    }

    public function enrichLayoutDefinition(?Concrete $object, array $context = []): static
    {
        $renderer = null;
        $class = $this->getRenderingClass();
        if (!empty($class)) {
            $renderer = Model\DataObject\ClassDefinition\Helper\DynamicTextResolver::resolveRenderingClass(
                $class
            );
        }

        $context['fieldname'] = $this->getName();
        $context['layout'] = $this;

        if ($renderer instanceof DynamicTextLabelInterface) {
            $result = $renderer->renderLayoutText($this->renderingData, $object, $context);
            $this->html = $result;
        }

        /** @var SandboxRenderer $sandbox */
        $sandbox = Catlyn::getContainer()->get(SandboxRenderer::class);

        try {
            $this->html = $sandbox->render($this->html, array_merge($context,
                [
                    'object' => $object,
                ]
            ));
        } catch (TwigError $e) {
            // sandbox violations, and functions or filters that are not allowed (unknown in the sandbox)
            Logger::err((string) $e);

            $this->html = sprintf('<h2>Error</h2>Failed rendering the template: <b>%s</b>.
                Please check your twig sandbox security policy or contact the administrator.',
                htmlspecialchars($e->getRawMessage(), ENT_QUOTES));
        }

        return $this;
    }
}
