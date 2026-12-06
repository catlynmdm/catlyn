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

namespace Catlyn\Bundle\AdminBundle\Controller\Admin\Document;

use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Document\Editable\EditableHandler;
use Catlyn\Event\DocumentEvents;
use Catlyn\Http\RequestParams;
use Catlyn\Localization\LocaleServiceInterface;
use Catlyn\Model\Document;
use Catlyn\Model\Element\ElementInterface;
use Catlyn\Model\Element\Service;
use Catlyn\Templating\Renderer\ActionRenderer;
use Symfony\Cmf\Bundle\RoutingBundle\Routing\DynamicRouter;
use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @internal
 */
class RenderletController extends AdminAbstractController
{
    /**
     * Handles editmode preview for renderlets
     */
    #[Route(path: '/document_tag/renderlet', name: 'catlyn_admin_document_renderlet_renderlet')]
    public function renderletAction(
        Request $request,
        ActionRenderer $actionRenderer,
        EditableHandler $editableHandler,
        LocaleServiceInterface $localeService,
        EventDispatcherInterface $eventDispatcher
    ): Response {
        $query = $request->query->all();
        $attributes = [];

        // load element to make sure the request is valid
        $element = $this->loadElement($request);

        $event = new GenericEvent($this, [
            'requestParams' => array_merge($request->request->all(), $request->query->all()),
            'element' => $element,
        ]);
        $eventDispatcher->dispatch($event, DocumentEvents::EDITABLE_RENDERLET_PRE_RENDER);

        $controller = RequestParams::get($request, 'controller');

        // set document if set in request
        if ($documentId = RequestParams::get($request, 'catlyn_parentDocument')) {
            $document = Document\PageSnippet::getById((int) $documentId);
            if ($document) {
                $attributes = $actionRenderer->addDocumentAttributes($document, $attributes);
                unset($attributes[DynamicRouter::CONTENT_TEMPLATE]);
            }
        }

        // override template if set
        if ($template = RequestParams::get($request, 'template')) {
            $attributes[DynamicRouter::CONTENT_TEMPLATE] = $template;
        }

        foreach (['controller', 'action', 'module', 'bundle'] as $key) {
            if (isset($query[$key])) {
                unset($query[$key]);
            }
        }

        // setting locale manually here before rendering the action to make sure editables use the right locale - if this
        // is needed in multiple places, move this to the tag handler instead (see #1834)
        if (isset($attributes['_locale'])) {
            $localeService->setLocale($attributes['_locale']);
        }

        $result = $editableHandler->renderAction($controller, $attributes, $query);

        return new Response($result);
    }

    private function loadElement(Request $request): ElementInterface
    {
        $element = null;

        $id = RequestParams::get($request, 'id');
        $type = RequestParams::get($request, 'type');

        if ($id && $type) {
            $element = Service::getElementById($type, (int)$id);
        }

        if (!$element instanceof ElementInterface) {
            throw $this->createNotFoundException(sprintf('Element with type %s and ID %d was not found', $type ?: 'null', $id ?: 'null'));
        }

        if (!$element->isAllowed('view')) {
            throw $this->createAccessDeniedException(sprintf('Access to element with type %s and ID %d is not allowed', $type, $id));
        }

        return $element;
    }
}
