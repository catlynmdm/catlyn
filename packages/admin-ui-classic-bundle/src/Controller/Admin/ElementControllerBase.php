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

namespace Catlyn\Bundle\AdminBundle\Controller\Admin;

use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Bundle\AdminBundle\Event\AssetEvents;
use Catlyn\Bundle\AdminBundle\Event\Model\AssetDeleteInfoEvent;
use Catlyn\Bundle\AdminBundle\Event\Model\DataObjectDeleteInfoEvent;
use Catlyn\Bundle\AdminBundle\Event\Model\DocumentDeleteInfoEvent;
use Catlyn\Bundle\AdminBundle\Event\Model\ElementDeleteInfoEventInterface;
use Catlyn\Bundle\AdminBundle\Service\ElementServiceInterface;
use Catlyn\Event\DataObjectEvents;
use Catlyn\Event\DocumentEvents;
use Catlyn\Http\RequestParams;
use Catlyn\Logger;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject\AbstractObject;
use Catlyn\Model\Document;
use Catlyn\Model\Element\ElementInterface;
use Catlyn\Model\Element\Service;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @internal
 */
abstract class ElementControllerBase extends AdminAbstractController
{
    public function __construct(
        protected ElementServiceInterface $elementService
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    protected function getTreeNodeConfig(ElementInterface $element): array
    {
        return [];
    }

    #[Route(path: '/tree-get-root', name: 'treegetroot', methods: ['GET'])]
    public function treeGetRootAction(Request $request): JsonResponse
    {
        $type = RequestParams::get($request, 'elementType');
        $allowedTypes = ['asset', 'document', 'object'];

        $id = 1;
        if (RequestParams::get($request, 'id')) {
            $id = (int)RequestParams::get($request, 'id');
        }

        if (in_array($type, $allowedTypes)) {
            $root = Service::getElementById($type, $id);
            if ($root?->isAllowed('list')) {
                return $this->adminJson($this->getTreeNodeConfig($root));
            }

            return $this->adminJson(['success' => false, 'id' =>  $id]);
        }

        return $this->adminJson(['success' => false, 'message' => 'missing_permission']);
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/delete-info', name: 'deleteinfo', methods: ['GET'])]
    public function deleteInfoAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $hasDependency = false;
        $errors = false;
        $deleteJobs = [];
        $itemResults = [];

        $totalChildren = 0;

        $ids = RequestParams::get($request, 'id');
        $ids = explode(',', $ids);
        $type = RequestParams::get($request, 'type');

        foreach ($ids as $id) {
            try {
                $element = Service::getElementById($type, (int) $id);
                if (!$element) {
                    continue;
                }

                if (!$hasDependency) {
                    $hasDependency = $element->getDependencies()->isRequired();
                }
            } catch (\Exception $e) {
                Logger::err('failed to access element with id: ' . $id);

                continue;
            }

            // check for children
            if ($element instanceof ElementInterface) {
                $event = null;
                $eventName = null;

                if ($element instanceof Asset) {
                    $event = new AssetDeleteInfoEvent($element);
                    $eventName = AssetEvents::DELETE_INFO;
                } elseif ($element instanceof Document) {
                    $event = new DocumentDeleteInfoEvent($element);
                    $eventName = DocumentEvents::DELETE_INFO;
                } elseif ($element instanceof AbstractObject) {
                    $event = new DataObjectDeleteInfoEvent($element);
                    $eventName = DataObjectEvents::DELETE_INFO;
                }
                if ($element->isLocked()) {
                    $itemResults[] = [
                        'id' => $element->getId(),
                        'type' => $element->getType(),
                        'key' => $element->getKey(),
                        'reason' => 'Element is locked',
                        'allowed' => false,
                    ];
                    $errors |= true;

                    continue;
                }

                if ($event instanceof ElementDeleteInfoEventInterface) {
                    $eventDispatcher->dispatch($event, $eventName);

                    if (!$event->getDeletionAllowed()) {
                        $itemResults[] = [
                            'id' => $element->getId(),
                            'type' => $element->getType(),
                            'key' => $element->getKey(),
                            'reason' => $event->getReason(),
                            'allowed' => false,
                        ];
                        $errors |= true;

                        continue;
                    }
                }

                $itemResults[] = [
                    'id' => $element->getId(),
                    'type' => $element->getType(),
                    'key' => $element->getKey(),
                    'path' => $element->getPath(),
                    'allowed' => true,
                ];

                $deleteJobs[] = [[
                    'url' => $this->generateUrl('catlyn_admin_recyclebin_add'),
                    'method' => 'POST',
                    'params' => [
                        'type' => $type,
                        'id' => $element->getId(),
                    ],
                ]];

                $hasChildren = $element->hasChildren();
                if (!$hasDependency) {
                    $hasDependency = $hasChildren;
                }

                if ($hasChildren) {
                    // get amount of children
                    $list = $element::getList(['unpublished' => true]);
                    $pathColumn = 'path';
                    $list->setCondition($pathColumn . ' LIKE ?', [$element->getRealFullPath() . '/%']);
                    $children = $list->getTotalCount();
                    $totalChildren += $children;

                    if ($children > 0) {
                        $deleteObjectsPerRequest = 5;
                        for ($i = 0, $iMax = ceil($children / $deleteObjectsPerRequest); $i < $iMax; $i++) {
                            $deleteJobs[] = [[
                                'url' => $request->getBaseUrl() . '/admin/' . $type . '/delete',
                                'method' => 'DELETE',
                                'params' => [
                                    'step' => $i,
                                    'amount' => $deleteObjectsPerRequest,
                                    'type' => 'children',
                                    'id' => $element->getId(),
                                ],
                            ]];
                        }
                    }
                }

                // the element itself is the last one
                $deleteJobs[] = [[
                    'url' => $request->getBaseUrl() . '/admin/' . $type . '/delete',
                    'method' => 'DELETE',
                    'params' => [
                        'id' => $element->getId(),
                    ],
                ]];
            }
        }

        // get the element key in case of just one
        $elementKey = false;
        if (count($ids) === 1) {
            $element = Service::getElementById($type, (int) $ids[0]);

            if ($element instanceof ElementInterface) {
                $elementKey = $element->getKey();
            }
        }

        return $this->adminJson([
            'hasDependencies' => $hasDependency,
            'children' => $totalChildren,
            'deletejobs' => $deleteJobs,
            'batchDelete' => count($ids) > 1,
            'elementKey' => $elementKey,
            'errors' => $errors,
            'itemResults' => $itemResults,
        ]);
    }
}
