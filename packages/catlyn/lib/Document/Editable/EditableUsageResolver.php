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

namespace Catlyn\Document\Editable;

use Catlyn\Document\Renderer\DocumentRendererInterface;
use Catlyn\Http\Request\Resolver\EditmodeResolver;
use Catlyn\Model\Document;
use Catlyn\Model\Document\Editable\Block;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @internal
 */
class EditableUsageResolver
{
    protected ?UsageRecorderSubscriber $subscriber = null;

    protected EventDispatcherInterface $dispatcher;

    protected DocumentRendererInterface $renderer;

    public function __construct(EventDispatcherInterface $eventDispatcher, DocumentRendererInterface $documentRenderer)
    {
        $this->dispatcher = $eventDispatcher;
        $this->renderer = $documentRenderer;
    }

    public function getUsedEditableNames(Document\PageSnippet $document): array
    {
        $this->registerEventSubscriber();

        // we render in editmode, so that we can ensure all elements that can be edited are present in the export
        // this is especially necessary when lazy loading certain elements on a page (eg. using ajax-include and similar solutions)
        $this->renderer->render($document, [
            EditmodeResolver::ATTRIBUTE_EDITMODE => true,
            Block::ATTRIBUTE_IGNORE_EDITMODE_INDICES => true,
            ]);
        $names = $this->subscriber->getRecordedEditableNames();
        $this->unregisterEventSubscriber();

        $names = array_unique($names);

        return $names;
    }

    protected function registerEventSubscriber(): void
    {
        if (!$this->subscriber) {
            $this->subscriber = new UsageRecorderSubscriber();
            $this->dispatcher->addSubscriber($this->subscriber);
        }
    }

    protected function unregisterEventSubscriber(): void
    {
        if ($this->subscriber) {
            $this->dispatcher->removeSubscriber($this->subscriber);
            $this->subscriber = null;
        }
    }
}
