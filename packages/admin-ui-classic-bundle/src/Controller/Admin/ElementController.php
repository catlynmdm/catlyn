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
use Catlyn\Bundle\AdminBundle\DependencyInjection\CatlynAdminExtension;
use Catlyn\Bundle\AdminBundle\Event\AdminEvents;
use Catlyn\Db;
use Catlyn\Event\Model\ResolveElementEvent;
use Catlyn\Http\RequestParams;
use Catlyn\Logger;
use Catlyn\Model;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\Document;
use Catlyn\Model\Element;
use Catlyn\Model\Version;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 *
 * @internal
 */
class ElementController extends AdminAbstractController
{
    #[Route(path: '/element/lock-element', name: 'catlyn_admin_element_lockelement', methods: ['PUT'])]
    public function lockElementAction(Request $request): Response
    {
        Element\Editlock::lock($request->request->getInt('id'), $request->request->get('type'), $request->getSession()->getId());

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/element/unlock-element', name: 'catlyn_admin_element_unlockelement', methods: ['PUT'])]
    public function unlockElementAction(Request $request): Response
    {
        Element\Editlock::unlock((int)RequestParams::get($request, 'id'), RequestParams::get($request, 'type'));

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/element/unlock-elements', name: 'catlyn_admin_element_unlockelements', methods: ['POST'])]
    public function unlockElementsAction(Request $request): Response
    {
        $request = json_decode($request->getContent(), true) ?? [];
        foreach ($request['elements'] as $elementIdentifierData) {
            Element\Editlock::unlock((int)$elementIdentifierData['id'], $elementIdentifierData['type']);
        }

        return $this->adminJson(['success' => true]);
    }

    /**
     * Returns the element data denoted by the given type and ID or path.
     */
    #[Route(path: '/element/get-subtype', name: 'catlyn_admin_element_getsubtype', methods: ['GET'])]
    public function getSubtypeAction(Request $request): JsonResponse
    {
        $idOrPath = trim($request->query->get('id', ''));
        $type = $request->query->get('type');

        $event = new ResolveElementEvent($type, $idOrPath);
        \Catlyn::getEventDispatcher()->dispatch($event, AdminEvents::RESOLVE_ELEMENT);
        $idOrPath = $event->getId();
        $type = $event->getType();

        if (is_numeric($idOrPath)) {
            $el = Element\Service::getElementById($type, (int) $idOrPath);
        } else {
            if ($type == 'document') {
                $el = Document\Service::getByUrl($idOrPath);
            } else {
                $el = Element\Service::getElementByPath($type, $idOrPath);
            }
        }

        if ($el) {
            $subtype = null;
            if ($el instanceof Asset || $el instanceof Document) {
                $subtype = $el->getType();
            } elseif ($el instanceof DataObject\Concrete) {
                $subtype = $el->getClassName();
            } elseif ($el instanceof DataObject\Folder) {
                $subtype = 'folder';
            }

            return $this->adminJson([
                'subtype' => $subtype,
                'id' => $el->getId(),
                'type' => $type,
                'success' => true,
            ]);
        } else {
            return $this->adminJson([
                'success' => false,
            ]);
        }
    }

    protected function processNoteTypesFromParameters(string $parameterName): JsonResponse
    {
        $config = $this->getParameter($parameterName);
        $result = [];
        foreach ($config as $configEntry) {
            $result[] = [
                'name' => $configEntry,
            ];
        }

        return $this->adminJson(['noteTypes' => $result]);
    }

    #[Route(path: '/element/note-types', name: 'catlyn_admin_element_notetypes', methods: ['GET'])]
    public function noteTypes(Request $request): JsonResponse
    {
        switch (RequestParams::get($request, 'ctype')) {
            case 'document':
                return $this->processNoteTypesFromParameters(CatlynAdminExtension::PARAM_DOCUMENTS_NOTES_EVENTS_TYPES);
            case 'asset':
                return $this->processNoteTypesFromParameters(CatlynAdminExtension::PARAM_ASSETS_NOTES_EVENTS_TYPES);
            case 'object':
                return $this->processNoteTypesFromParameters(CatlynAdminExtension::PARAM_DATAOBJECTS_NOTES_EVENTS_TYPES);
            default:
                return $this->adminJson(['noteTypes' => []]);
        }
    }

    #[Route(path: '/element/note-list', name: 'catlyn_admin_element_notelist', methods: ['POST'])]
    public function noteListAction(Request $request): JsonResponse
    {
        $this->checkPermission('notes_events');

        if ($request->query->get('xaction') === 'destroy') {
            $data = $this->decodeJson($request->request->get('data'));
            $success = false;
            if (($note = Element\Note::getById($data['id'])) && !$note->getLocked()) {
                $note->delete();
                $success = true;
            }

            return $this->adminJson(['success' => $success]);
        }

        $list = new Element\Note\Listing();

        $offset = (int) RequestParams::get($request, 'start', 0);
        $limit = RequestParams::get($request, 'limit');
        $limit = $limit ? (int) $limit : null;

        $list->setLimit($limit);
        $list->setOffset($offset);

        $sortingSettings = \Catlyn\Bundle\AdminBundle\Helper\QueryParams::extractSortingSettings(array_merge($request->request->all(), $request->query->all()));
        if ($sortingSettings['orderKey'] && $sortingSettings['order']) {
            $list->setOrderKey($sortingSettings['orderKey']);
            $list->setOrder($sortingSettings['order']);
        } else {
            $list->setOrderKey(['date', 'id']);
            $list->setOrder(['DESC', 'DESC']);
        }

        $conditions = [];
        $filterText = RequestParams::get($request, 'filterText');

        if ($filterText) {
            $conditions[] = '('
                . '`title` LIKE ' . $list->quote('%'. $filterText .'%')
                . ' OR `description` LIKE ' . $list->quote('%'.$filterText.'%')
                . ' OR `type` LIKE ' . $list->quote('%'.$filterText.'%')
                . ' OR `user` IN (SELECT `id` FROM `users` WHERE `name` LIKE ' . $list->quote('%'.$filterText.'%') . ')'
                . " OR DATE_FORMAT(FROM_UNIXTIME(`date`), '%Y-%m-%d') LIKE " . $list->quote('%'.$filterText.'%')
                . ')';
        }

        $filterJson = RequestParams::get($request, 'filter');
        if ($filterJson) {
            $db = Db::get();
            $filters = $this->decodeJson($filterJson);
            $propertyKey = 'property';
            $comparisonKey = 'operator';

            foreach ($filters as $filter) {
                $operator = '=';

                if ($filter['type'] == 'string') {
                    $operator = 'LIKE';
                } elseif ($filter['type'] == 'numeric') {
                    if ($filter[$comparisonKey] == 'lt') {
                        $operator = '<';
                    } elseif ($filter[$comparisonKey] == 'gt') {
                        $operator = '>';
                    } elseif ($filter[$comparisonKey] == 'eq') {
                        $operator = '=';
                    }
                } elseif ($filter['type'] == 'date') {
                    if ($filter[$comparisonKey] == 'lt') {
                        $operator = '<';
                    } elseif ($filter[$comparisonKey] == 'gt') {
                        $operator = '>';
                    } elseif ($filter[$comparisonKey] == 'eq') {
                        $operator = '=';
                    }
                    $filter['value'] = strtotime($filter['value']);
                } elseif ($filter[$comparisonKey] == 'list') {
                    $operator = '=';
                } elseif ($filter[$comparisonKey] == 'boolean') {
                    $operator = '=';
                    $filter['value'] = (int) $filter['value'];
                }
                // system field
                $value = ($filter['value']??'');
                if ($operator == 'LIKE') {
                    $value = '%' . $value . '%';
                }

                if ($filter[$propertyKey] == 'user') {
                    $conditions[] = '`user` IN (SELECT `id` FROM `users` WHERE `name` LIKE ' . $list->quote($value) . ')';
                } else {
                    if ($filter['type'] == 'date' && $filter[$comparisonKey] == 'eq') {
                        $maxTime = $value + (86400 - 1); //specifies the top point of the range used in the condition
                        $dateCondition = '`' . $filter[$propertyKey] . '` ' . ' BETWEEN ' . $db->quote((string) $value) . ' AND ' . $db->quote((string) $maxTime);
                        $conditions[] = $dateCondition;
                    } else {
                        $conditions[] = \Catlyn\Db\Helper::quoteIdentifier($db, $filter[$propertyKey]).' '.$operator.' '.$db->quote((string) $value);
                    }
                }
            }
        }

        if (RequestParams::get($request, 'cid') && RequestParams::get($request, 'ctype')) {
            $conditions[] = '(cid = ' . $list->quote(RequestParams::get($request, 'cid')) . ' AND ctype = ' . $list->quote(RequestParams::get($request, 'ctype')) . ')';
        }

        if (!empty($conditions)) {
            $condition = implode(' AND ', $conditions);
            $list->setCondition($condition);
        }

        $list->load();

        $notes = [];

        foreach ($list->getNotes() as $note) {
            $e = Element\Service::getNoteData($note);
            $notes[] = $e;
        }

        return $this->adminJson([
            'data' => $notes,
            'success' => true,
            'total' => $list->getTotalCount(),
        ]);
    }

    #[Route(path: '/element/note-add', name: 'catlyn_admin_element_noteadd', methods: ['POST'])]
    public function noteAddAction(Request $request): JsonResponse
    {
        $this->checkPermission('notes_events');

        $note = new Element\Note();
        $note->setCid((int) RequestParams::get($request, 'cid'));
        $note->setCtype(RequestParams::get($request, 'ctype'));
        $note->setDate(time());
        $note->setTitle(RequestParams::get($request, 'title'));
        $note->setDescription(RequestParams::get($request, 'description'));
        $note->setType(RequestParams::get($request, 'type'));
        $note->setLocked(false);
        $note->save();

        return $this->adminJson([
            'success' => true,
        ]);
    }

    #[Route(path: '/element/find-usages', name: 'catlyn_admin_element_findusages', methods: ['GET'])]
    public function findUsagesAction(Request $request): JsonResponse
    {
        $element = null;
        if ($request->query->get('id')) {
            $element = Element\Service::getElementById($request->query->get('type'), $request->query->getInt('id'));
        } elseif ($request->query->get('path')) {
            $element = Element\Service::getElementByPath($request->query->get('type'), $request->query->get('path'));
        }

        $results = [];
        $success = false;
        $hasHidden = false;
        $total = 0;
        $limit = (int)RequestParams::get($request, 'limit', 50);
        $offset = (int)RequestParams::get($request, 'start', 0);

        if ($element instanceof Element\ElementInterface) {
            $total = $element->getDependencies()->getRequiredByTotalCount();

            if (RequestParams::get($request, 'sort')) {
                $sort = json_decode(RequestParams::get($request, 'sort'))[0];
                $orderBy = $sort->property;
                $orderDirection = $sort->direction;
            } else {
                $orderBy = null;
                $orderDirection = null;
            }

            $queryOffset = $offset;
            $queryLimit = $limit;

            while (count($results) < min($limit, $total) && $queryOffset < $total) {
                $elements = $element->getDependencies()
                    ->getRequiredByWithPath($queryOffset, $queryLimit, $orderBy, $orderDirection);

                foreach ($elements as $el) {
                    $item = Element\Service::getElementById($el['type'], $el['id']);

                    if ($item instanceof Element\ElementInterface) {
                        if ($item->isAllowed('list')) {
                            $results[] = $el;
                        } else {
                            $hasHidden = true;
                        }
                    }
                }

                $queryOffset += count($elements);
                $queryLimit = $limit - count($results);
            }

            $success = true;
        }

        return $this->adminJson([
            'data' => $results,
            'total' => $total,
            'hasHidden' => $hasHidden,
            'success' => $success,
        ]);
    }

    #[Route(path: '/element/get-replace-assignments-batch-jobs', name: 'catlyn_admin_element_getreplaceassignmentsbatchjobs', methods: ['GET'])]
    public function getReplaceAssignmentsBatchJobsAction(Request $request): JsonResponse
    {
        $element = null;

        if ($request->query->get('id')) {
            $element = Element\Service::getElementById($request->query->get('type'), $request->query->getInt('id'));
        } elseif ($request->query->get('path')) {
            $element = Element\Service::getElementByPath($request->query->get('type'), $request->query->get('path'));
        }

        if ($element instanceof Element\ElementInterface) {
            return $this->adminJson([
                'success' => true,
                'jobs' => $element->getDependencies()->getRequiredBy(),
            ]);
        } else {
            return $this->adminJson(['success' => false], Response::HTTP_NOT_FOUND);
        }
    }

    #[Route(path: '/element/replace-assignments', name: 'catlyn_admin_element_replaceassignments', methods: ['POST'])]
    public function replaceAssignmentsAction(Request $request): JsonResponse
    {
        $success = false;
        $message = '';
        $element = Element\Service::getElementById($request->request->get('type'), $request->request->getInt('id'));
        $sourceEl = Element\Service::getElementById($request->request->get('sourceType'), $request->request->getInt('sourceId'));
        $targetEl = Element\Service::getElementById($request->request->get('targetType'), $request->request->getInt('targetId'));

        if ($element && $sourceEl && $targetEl
            && RequestParams::get($request, 'sourceType') == RequestParams::get($request, 'targetType')
            && $sourceEl->getType() == $targetEl->getType()
            && $element->isAllowed('save')
        ) {
            $rewriteConfig = [
                RequestParams::get($request, 'sourceType') => [
                    $sourceEl->getId() => $targetEl->getId(),
                ],
            ];

            if ($element instanceof Document) {
                $element = Document\Service::rewriteIds($element, $rewriteConfig);
            } elseif ($element instanceof DataObject\AbstractObject) {
                $element = DataObject\Service::rewriteIds($element, $rewriteConfig);
            } elseif ($element instanceof Asset) {
                $element = Asset\Service::rewriteIds($element, $rewriteConfig);
            }

            $element->setUserModification($this->getAdminUser()->getId());
            $element->save();

            $success = true;
        } else {
            $message = 'source-type and target-type do not match';
        }

        return $this->adminJson([
            'success' => $success,
            'message' => $message,
        ]);
    }

    #[Route(path: '/element/unlock-propagate', name: 'catlyn_admin_element_unlockpropagate', methods: ['PUT'])]
    public function unlockPropagateAction(Request $request): JsonResponse
    {
        $success = false;

        $element = Element\Service::getElementById($request->request->get('type'), $request->request->getInt('id'));
        if ($element) {
            $element->unlockPropagate();
            $success = true;
        }

        return $this->adminJson([
            'success' => $success,
        ]);
    }

    #[Route(path: '/element/type-path', name: 'catlyn_admin_element_typepath', methods: ['GET'])]
    public function typePathAction(Request $request): JsonResponse
    {
        $id = $request->query->getInt('id');
        $type = $request->query->get('type');
        $data = [];

        if ($type === 'asset') {
            $element = Asset::getById($id);
        } elseif ($type === 'document') {
            $element = Document::getById($id);
        } else {
            $element = DataObject::getById($id);
        }

        if (!$element) {
            $data['success'] = false;

            return $this->adminJson($data);
        }

        $typePath = Element\Service::getTypePath($element);

        $data['success'] = true;
        $data['index'] = method_exists($element, 'getIndex') ? (int) $element->getIndex() : 0;
        $data['idPath'] = Element\Service::getIdPath($element);
        $data['typePath'] = $typePath;
        $data['fullpath'] = $element->getRealFullPath();

        if ($type !== 'asset') {
            $sortIndexPath = Element\Service::getSortIndexPath($element);
            $data['sortIndexPath'] = $sortIndexPath;
        }

        return $this->adminJson($data);
    }

    #[Route(path: '/element/version-update', name: 'catlyn_admin_element_versionupdate', methods: ['PUT'])]
    public function versionUpdateAction(Request $request): JsonResponse
    {
        $data = $this->decodeJson(RequestParams::get($request, 'data'));

        $version = Version::getById($data['id']);

        if ($data['public'] != $version->getPublic() || $data['note'] != $version->getNote()) {
            $version->setPublic($data['public']);
            $version->setNote($data['note']);
            $version->save();
        }

        return $this->adminJson(['success' => true]);
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/element/get-nice-path', name: 'catlyn_admin_element_getnicepath', methods: ['POST'])]
    public function getNicePathAction(Request $request): JsonResponse
    {
        $source = $this->decodeJson(RequestParams::get($request, 'source'));
        if ($source['type'] != 'object') {
            throw new \Exception('currently only objects as source elements are supported');
        }
        $result = [];
        $id = $source['id'];
        $source = DataObject\Concrete::getById($id);
        if (RequestParams::get($request, 'context')) {
            $context = $this->decodeJson(RequestParams::get($request, 'context'));
        } else {
            $context = [];
        }

        $ownerType = $context['containerType'];
        $fieldname = $context['fieldname'];

        $fd = $this->getNicePathFormatterFieldDefinition($source, $context);

        $targets = $this->decodeJson(RequestParams::get($request, 'targets'));

        $result = $this->convertResultWithPathFormatter($source, $context, $result, $targets);

        if ($request->request->getBoolean('loadEditModeData')) {
            $idProperty = RequestParams::get($request, 'idProperty', 'id');
            $methodName = 'get' . ucfirst($fieldname);
            if ($ownerType == 'object' && method_exists($source, $methodName)) {
                $data = DataObject\Service::useInheritedValues(true, [$source, $methodName]);
                $editModeData = $fd->getDataForEditmode($data, $source);
                // Inherited values show as an empty array
                if (is_array($editModeData) && !empty($editModeData)) {
                    foreach ($editModeData as $relationObjectAttribute) {
                        $relationObjectAttribute['$$nicepath'] =
                            isset($relationObjectAttribute[$idProperty]) && isset($result[$relationObjectAttribute[$idProperty]]) ? $result[$relationObjectAttribute[$idProperty]] : null;
                        $result[$relationObjectAttribute[$idProperty]] = $relationObjectAttribute;
                    }
                } else {
                    foreach ($result as $resultItemId => $resultItem) {
                        $result[$resultItemId] = ['$$nicepath' => $resultItem];
                    }
                }
            } else {
                Logger::error('Loading edit mode data is not supported for ownertype: ' . $ownerType);
            }
        }

        return $this->adminJson(['success' => true, 'data' => $result]);
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/element/get-versions', name: 'catlyn_admin_element_getversions', methods: ['GET'])]
    public function getVersionsAction(Request $request): JsonResponse
    {
        $id = (int)RequestParams::get($request, 'id');
        $type = RequestParams::get($request, 'elementType');
        $allowedTypes = ['asset', 'document', 'object'];

        if ($id && in_array($type, $allowedTypes)) {
            $element = Model\Element\Service::getElementById($type, $id);
            if ($element) {
                if ($element->isAllowed('versions')) {
                    $schedule = $element->getScheduledTasks();
                    $schedules = [];
                    foreach ($schedule as $task) {
                        if ($task->getActive()) {
                            $schedules[$task->getVersion()] = $task->getDate();
                        }
                    }

                    //only load auto-save versions from current user
                    $list = new Version\Listing();
                    $list->setLoadAutoSave(true);
                    $list->setCondition('cid = ? AND ctype = ? AND (autoSave=0 OR (autoSave=1 AND userId = ?)) ', [
                        $element->getId(),
                        Element\Service::getElementType($element),
                        $this->getAdminUser()->getId(),
                    ])
                        ->setOrderKey('date')
                        ->setOrder('ASC');

                    $versions = $list->load();

                    $versions = Model\Element\Service::getSafeVersionInfo($versions);
                    $versions = array_reverse($versions); //reverse array to sort by ID DESC
                    foreach ($versions as &$version) {
                        $version['scheduled'] = null;
                        if (array_key_exists($version['id'], $schedules)) {
                            $version['scheduled'] = $schedules[$version['id']];
                        }
                    }

                    return $this->adminJson(['versions' => $versions]);
                } else {
                    throw $this->createAccessDeniedException('Permission denied, ' . $type . ' id [' . $id . ']');
                }
            } else {
                throw $this->createNotFoundException($type . ' with id [' . $id . "] doesn't exist");
            }
        }

        throw $this->createNotFoundException('Element type not found');
    }

    #[Route(path: '/element/delete-draft', name: 'catlyn_admin_element_deletedraft', methods: ['DELETE'])]
    public function deleteDraftAction(Request $request): JsonResponse
    {
        $version = Version::getById((int) RequestParams::get($request, 'id'));
        if ($version) {
            $version->delete();
        }

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/element/delete-version', name: 'catlyn_admin_element_deleteversion', methods: ['DELETE'])]
    public function deleteVersionAction(Request $request): JsonResponse
    {
        $version = Model\Version::getById((int) RequestParams::get($request, 'id'));
        $version->delete();

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/element/delete-all-versions', name: 'catlyn_admin_element_deleteallversion', methods: ['DELETE'])]
    public function deleteAllVersionAction(Request $request): JsonResponse
    {
        $elementId = $request->request->getInt('id');
        $elementModificationdate = $request->request->get('date');
        $elementType = $request->request->get('type');

        $versions = new Model\Version\Listing();
        $versions->setCondition('cid = ' . $versions->quote($elementId) .
            ' AND date <> ' . $versions->quote($elementModificationdate) .
            ' AND ctype = ' . $versions->quote($elementType)
        );
        foreach ($versions->load() as $vkey => $version) {
            $version->delete();
        }

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/element/get-requires-dependencies', name: 'catlyn_admin_element_getrequiresdependencies', methods: ['GET'])]
    public function getRequiresDependenciesAction(Request $request): JsonResponse
    {
        $id = $request->query->getInt('id');
        $type = $request->query->get('elementType');
        $allowedTypes = ['asset', 'document', 'object'];
        $offset = (int) RequestParams::get($request, 'start', 0);
        $limit = (int) RequestParams::get($request, 'limit', 25);
        $filterRequires = RequestParams::get($request, 'filter');
        $value = null;
        $elements = null;

        if ($id && in_array($type, $allowedTypes)) {
            $element = Model\Element\Service::getElementById($type, $id);
            $dependencies = $element->getDependencies();

            if ($filterRequires) {
                $filters = $this->decodeJson($filterRequires);

                foreach ($filters as $filter) {

                    if ($filter['type'] == 'string') {
                        $value = ($filter['value']??'');
                    }

                    $elements = $element->getDependencies()->getFilterRequiresByPath($offset, $limit, $value);

                }

                $result = [
                    'start' => $offset,
                    'limit' => $limit,
                    'requires' => [],  // Initialize 'requires' as an empty array
                ];

                if (count($elements) > 0) {
                    $result = Model\Element\Service::getFilterRequiresForFrontend($elements);
                    $result['total'] = count($result['requires']);

                    return $this->adminJson($result);
                } else {
                    return $this->adminJson($elements);
                }

            }

            if ($element instanceof Model\Element\ElementInterface) {
                $dependenciesResult = Model\Element\Service::getRequiresDependenciesForFrontend($dependencies, $offset, $limit);

                $dependenciesResult['start'] = $offset;
                $dependenciesResult['limit'] = $limit;
                $dependenciesResult['total'] = $dependencies->getRequiresTotalCount();

                return $this->adminJson($dependenciesResult);
            }
        }

        return $this->adminJson(false);
    }

    #[Route(path: '/element/get-required-by-dependencies', name: 'catlyn_admin_element_getrequiredbydependencies', methods: ['GET'])]
    public function getRequiredByDependenciesAction(Request $request): JsonResponse
    {
        $id = $request->query->getInt('id');
        $type = $request->query->get('elementType');
        $allowedTypes = ['asset', 'document', 'object'];
        $offset = (int) RequestParams::get($request, 'start', 0);
        $limit = (int) RequestParams::get($request, 'limit', 25);
        $filterRequiredBy = RequestParams::get($request, 'filter');
        $value = null;
        $elements = null;

        if ($id && in_array($type, $allowedTypes)) {
            $element = Model\Element\Service::getElementById($type, $id);
            $dependencies = $element->getDependencies();

            if ($filterRequiredBy) {
                $filters = $this->decodeJson($filterRequiredBy);

                foreach ($filters as $filter) {

                    if ($filter['type'] == 'string') {
                        $value = ($filter['value']??'');
                    }

                    $elements = $element->getDependencies()->getFilterRequiredByPath($offset, $limit, $value);

                }

                $result = [
                    'start' => $offset,
                    'limit' => $limit,
                    'requiredBy' => [], // Initialize 'requiredBy' as an empty array
                ];

                if (count($elements) > 0) {
                    $result = Model\Element\Service::getFilterRequiredByPathForFrontend($elements);
                    $result['total'] = count($result['requiredBy']);

                    return $this->adminJson($result);
                } else {
                    return $this->adminJson($elements);
                }

            }

            if ($element instanceof Model\Element\ElementInterface) {
                $dependenciesResult = Model\Element\Service::getRequiredByDependenciesForFrontend($dependencies, $offset, $limit);

                $dependenciesResult['start'] = $offset;
                $dependenciesResult['limit'] = $limit;
                $dependenciesResult['total'] = $dependencies->getRequiredByTotalCount();

                return $this->adminJson($dependenciesResult);
            }
        }

        return $this->adminJson(false);
    }

    #[Route(path: '/element/get-predefined-properties', name: 'catlyn_admin_element_getpredefinedproperties', methods: ['GET'])]
    public function getPredefinedPropertiesAction(Request $request, TranslatorInterface $translator): JsonResponse
    {
        $properties = [];
        $type = RequestParams::get($request, 'elementType');
        $query = RequestParams::get($request, 'query');
        $allowedTypes = ['asset', 'document', 'object'];

        if (in_array($type, $allowedTypes, true)) {
            $list = new Model\Property\Predefined\Listing();
            $list->setFilter(function (Model\Property\Predefined $predefined) use ($type, $query, $translator) {
                if (!str_contains($predefined->getCtype(), $type)) {
                    return false;
                }
                if ($query && stripos($translator->trans($predefined->getName(), [], 'admin'), $query) === false) {
                    return false;
                }

                return true;
            });

            foreach ($list->getProperties() as $type) {
                $properties[] = $type->getObjectVars();
            }
        }

        return $this->adminJson(['properties' => $properties]);
    }

    #[Route(path: '/element/analyze-permissions', name: 'catlyn_admin_element_analyzepermissions', methods: ['POST'])]
    public function analyzePermissionsAction(Request $request): Response
    {
        $userId = $request->request->getInt('userId');
        if ($userId) {
            $userList = [];
            if ($user = Model\User::getById($userId)) {
                $userList[] = $user;
            }
        } else {
            $userList = new Model\User\Listing();
            $userList->setCondition('`type` = ?', ['user']);
            $userList = $userList->load();
        }

        $elementType = $request->request->get('elementType');
        $elementId = $request->request->getInt('elementId');

        $element = Element\Service::getElementById($elementType, $elementId);

        $result = Element\PermissionChecker::check($element, $userList);

        return $this->adminJson(
            [
                'data' => $result,
                'success' => true,
            ]
        );
    }

    /**
     * @throws \Exception
     */
    protected function getNicePathFormatterFieldDefinition(DataObject\Concrete $source, array $context): DataObject\ClassDefinition\Data|bool|null
    {
        $ownerType = $context['containerType'];
        $fieldname = $context['fieldname'];
        $fd = null;

        if ($ownerType == 'object') {
            $subContainerType = isset($context['subContainerType']) ? $context['subContainerType'] : null;
            if ($subContainerType) {
                $subContainerKey = $context['subContainerKey'];
                $subContainer = $source->getClass()->getFieldDefinition($subContainerKey);
                if (method_exists($subContainer, 'getFieldDefinition')) {
                    $fd = $subContainer->getFieldDefinition($fieldname);
                }
            } else {
                $fd = $source->getClass()->getFieldDefinition($fieldname);
            }
        } elseif ($ownerType == 'localizedfield') {
            $localizedfields = $source->getClass()->getFieldDefinition('localizedfields');
            if ($localizedfields instanceof DataObject\ClassDefinition\Data\Localizedfields) {
                $fd = $localizedfields->getFieldDefinition($fieldname);
            }
        } elseif ($ownerType == 'objectbrick') {
            $fdBrick = DataObject\Objectbrick\Definition::getByKey($context['containerKey']);
            $fd = $fdBrick->getFieldDefinition($fieldname);
        } elseif ($ownerType == 'fieldcollection') {
            $containerKey = $context['containerKey'];
            $fdCollection = DataObject\Fieldcollection\Definition::getByKey($containerKey);
            if (($context['subContainerType'] ?? null) === 'localizedfield') {
                /** @var DataObject\ClassDefinition\Data\Localizedfields $fdLocalizedFields */
                $fdLocalizedFields = $fdCollection->getFieldDefinition('localizedfields');
                $fd = $fdLocalizedFields->getFieldDefinition($fieldname);
            } else {
                $fd = $fdCollection->getFieldDefinition($fieldname);
            }
        }

        return $fd;
    }

    /**
     * @throws \Exception
     */
    protected function convertResultWithPathFormatter(DataObject\Concrete $source, array $context, array $result, array $targets): array
    {
        $fd = $this->getNicePathFormatterFieldDefinition($source, $context);

        if ($fd instanceof DataObject\ClassDefinition\PathFormatterAwareInterface) {
            $formatter = $fd->getPathFormatterClass();

            if (null !== $formatter) {
                $pathFormatter = DataObject\ClassDefinition\Helper\PathFormatterResolver::resolvePathFormatter(
                    $fd->getPathFormatterClass()
                );

                if ($pathFormatter instanceof DataObject\ClassDefinition\PathFormatterInterface) {
                    $result = $pathFormatter->formatPath($result, $source, $targets, [
                        'fd' => $fd,
                        'context' => $context,
                    ]);
                }
            }
        }

        return $result;
    }
}
