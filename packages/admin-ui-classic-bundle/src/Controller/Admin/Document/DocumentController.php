<?php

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

use Catlyn\Http\RequestParams;
use function base64_encode;
use function basename;
use function date;
use Exception;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use Imagick;
use Catlyn;
use Catlyn\Bundle\AdminBundle\Controller\Admin\ElementControllerBase;
use Catlyn\Bundle\AdminBundle\Controller\Traits\AdminStyleTrait;
use Catlyn\Bundle\AdminBundle\Controller\Traits\UserNameTrait;
use Catlyn\Bundle\AdminBundle\Event\AdminEvents;
use Catlyn\Bundle\AdminBundle\Event\ElementAdminStyleEvent;
use Catlyn\Cache\RuntimeCache;
use Catlyn\Config;
use Catlyn\Controller\KernelControllerEventInterface;
use Catlyn\Db;
use Catlyn\Document\Renderer\DocumentRendererInterface;
use Catlyn\Event\Traits\RecursionBlockingEventDispatchHelperTrait;
use Catlyn\Image\HtmlToImage;
use Catlyn\Logger;
use Catlyn\Model\Document;
use Catlyn\Model\Document\DocType;
use Catlyn\Model\Element\ElementInterface;
use Catlyn\Model\Element\Service;
use Catlyn\Model\Exception\ConfigWriteException;
use Catlyn\Model\Site;
use Catlyn\Model\Version;
use Catlyn\Tool;
use Catlyn\Tool\Session;
use RuntimeException;
use function sprintf;
use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use function uniqid;
use function unlink;

/**
 *
 * @internal
 */
#[Route(path: '/document')]
class DocumentController extends ElementControllerBase implements KernelControllerEventInterface
{
    use AdminStyleTrait;
    use UserNameTrait;
    use RecursionBlockingEventDispatchHelperTrait;

    protected Document\Service $_documentService;

    #[Route(path: '/tree-get-root', name: 'catlyn_admin_document_document_treegetroot', methods: ['GET'])]
    public function treeGetRootAction(Request $request): JsonResponse
    {
        return parent::treeGetRootAction($request);
    }

    #[Route(path: '/delete-info', name: 'catlyn_admin_document_document_deleteinfo', methods: ['GET'])]
    public function deleteInfoAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        return parent::deleteInfoAction($request, $eventDispatcher);
    }

    #[Route(path: '/get-data-by-id', name: 'catlyn_admin_document_document_getdatabyid', methods: ['GET'])]
    public function getDataByIdAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $document = Document::getById((int) RequestParams::get($request, 'id'));

        if (!$document) {
            throw $this->createNotFoundException('Document not found');
        }

        $document = clone $document;
        $data = $document->getObjectVars();
        $data['versionDate'] = $document->getModificationDate();

        $userOwnerName = $this->getUserName($document->getUserOwner());
        $userModificationName = ($document->getUserOwner() == $document->getUserModification()) ? $userOwnerName : $this->getUserName($document->getUserModification());
        $data['userOwnerUsername'] = $userOwnerName['userName'];
        $data['userOwnerFullname'] = $userOwnerName['fullName'];
        $data['userModificationUsername'] = $userModificationName['userName'];
        $data['userModificationFullname'] = $userModificationName['fullName'];

        $data['php'] = [
            'classes' => array_merge([get_class($document)], array_values(class_parents($document))),
            'interfaces' => array_values(class_implements($document)),
        ];

        $this->addAdminStyle($document, ElementAdminStyleEvent::CONTEXT_EDITOR, $data);

        $event = new GenericEvent($this, [
            'data' => $data,
            'document' => $document,
        ]);
        $eventDispatcher->dispatch($event, AdminEvents::DOCUMENT_GET_PRE_SEND_DATA);
        $data = $event->getArgument('data');

        if ($document->isAllowed('view')) {
            return $this->adminJson($data);
        }

        throw $this->createAccessDeniedHttpException();
    }

    #[Route(path: '/tree-get-children-by-id', name: 'catlyn_admin_document_document_treegetchildrenbyid', methods: ['GET'])]
    public function treeGetChildrenByIdAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $allParams = array_merge($request->request->all(), $request->query->all());

        $filter = RequestParams::get($request, 'filter');
        $limit = (int)($allParams['limit'] ?? 100000000);
        $offset = (int)($allParams['start'] ?? 0);

        if (!is_null($filter)) {
            if (substr($filter, -1) != '*') {
                $filter .= '*';
            }
            $filter = str_replace('*', '%', $filter);
            $limit = 100;
            $offset = 0;
        }

        $document = Document::getById((int) $allParams['node']);
        if (!$document) {
            throw $this->createNotFoundException('Document was not found');
        }

        $documents = [];
        $cv = [];
        if ($document->hasChildren()) {
            if ($allParams['view']) {
                $cv = $this->elementService->getCustomViewById($allParams['view']);
            }

            $db = Db::get();

            $list = new Document\Listing();

            $condition = 'parentId =  ' . $db->quote((string) $document->getId());

            if (!$this->getAdminUser()->isAdmin()) {
                $userIds = $this->getAdminUser()->getRoles();
                $currentUserId = $this->getAdminUser()->getId();
                $userIds[] = $currentUserId;

                $inheritedPermission = $document->getDao()->isInheritingPermission('list', $userIds);

                $anyAllowedRowOrChildren = 'EXISTS(SELECT list FROM users_workspaces_document uwd WHERE userId IN (' . implode(',', $userIds) . ') AND list=1 AND LOCATE(CONCAT(`path`,`key`),cpath)=1 AND
                NOT EXISTS(SELECT list FROM users_workspaces_document WHERE userId =' . $currentUserId . '  AND list=0 AND cpath = uwd.cpath))';
                $isDisallowedCurrentRow = 'EXISTS(SELECT list FROM users_workspaces_document WHERE userId IN (' . implode(',', $userIds) . ')  AND cid = id AND list=0)';

                $condition .= ' AND IF(' . $anyAllowedRowOrChildren . ',1,IF(' . $inheritedPermission . ', ' . $isDisallowedCurrentRow . ' = 0, 0)) = 1';
            }

            if ($filter) {
                $condition = '(' . $condition . ')' . ' AND CAST(documents.key AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci LIKE ' . $db->quote((string) $filter);
            }

            $list->setCondition($condition);

            $list->setOrderKey(['index', 'id']);
            $list->setOrder(['asc', 'asc']);

            $list->setLimit($limit);
            $list->setOffset($offset);

            Service::addTreeFilterJoins($cv, $list);

            $beforeListLoadEvent = new GenericEvent($this, [
                'list' => $list,
                'context' => $allParams,
            ]);

            $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::DOCUMENT_LIST_BEFORE_LIST_LOAD);
            /** @var Document\Listing $list */
            $list = $beforeListLoadEvent->getArgument('list');

            $childrenList = $list->load();

            foreach ($childrenList as $childDocument) {
                $documentTreeNode = $this->elementService->getElementTreeNodeConfig($childDocument);
                // the !isset is for printContainer case, there are no permissions sets there
                if (!isset($documentTreeNode['permissions']['list']) || $documentTreeNode['permissions']['list'] == 1) {
                    $documents[] = $documentTreeNode;
                }
            }
        }

        //Hook for modifying return value - e.g. for changing permissions based on document data
        $event = new GenericEvent($this, [
            'documents' => $documents,
        ]);
        $eventDispatcher->dispatch($event, AdminEvents::DOCUMENT_TREE_GET_CHILDREN_BY_ID_PRE_SEND_DATA);
        $documents = $event->getArgument('documents');

        if ($allParams['limit']) {
            return $this->adminJson([
                'offset' => $offset,
                'limit' => $limit,
                'total' => $document->getChildAmount($this->getAdminUser()),
                'nodes' => $documents,
                'filter' => RequestParams::get($request, 'filter') ? RequestParams::get($request, 'filter') : '',
                'inSearch' => (int)RequestParams::get($request, 'inSearch'),
            ]);
        } else {
            return $this->adminJson($documents);
        }
    }

    #[Route(path: '/add', name: 'catlyn_admin_document_document_add', methods: ['POST'])]
    public function addAction(Request $request): JsonResponse
    {
        $success = false;
        $errorMessage = '';

        // check for permission
        $parentDocument = Document::getById((int)RequestParams::get($request, 'parentId'));
        $document = null;
        if ($parentDocument->isAllowed('create')) {
            $intendedPath = $parentDocument->getRealFullPath() . '/' . RequestParams::get($request, 'key');

            if (!Document\Service::pathExists($intendedPath)) {
                $createValues = [
                    'userOwner' => $this->getAdminUser()->getId(),
                    'userModification' => $this->getAdminUser()->getId(),
                    'published' => false,
                ];

                $createValues['key'] = Service::getValidKey(RequestParams::get($request, 'key'), 'document');

                // check for a docType
                $docType = Document\DocType::getById(RequestParams::get($request, 'docTypeId', ''));

                if ($docType) {
                    $createValues['template'] = $docType->getTemplate();
                    $createValues['controller'] = $docType->getController();
                    $createValues['staticGeneratorEnabled'] = $docType->getStaticGeneratorEnabled();
                } elseif ($translationsBaseDocumentId = RequestParams::get($request, 'translationsBaseDocument')) {
                    $translationsBaseDocument = Document::getById((int) $translationsBaseDocumentId);
                    if ($translationsBaseDocument instanceof Document\PageSnippet) {
                        $createValues['template'] = $translationsBaseDocument->getTemplate();
                        $createValues['controller'] = $translationsBaseDocument->getController();
                    }
                } elseif (RequestParams::get($request, 'type') == 'page' || RequestParams::get($request, 'type') == 'snippet' || RequestParams::get($request, 'type') == 'email') {
                    $createValues['controller'] = $this->getParameter('catlyn.documents.default_controller');
                }

                if (RequestParams::get($request, 'inheritanceSource')) {
                    $createValues['contentMainDocumentId'] = RequestParams::get($request, 'inheritanceSource');
                }

                switch (RequestParams::get($request, 'type')) {
                    case 'page':
                        $document = Document\Page::create($parentDocument->getId(), $createValues, false);
                        $document->setTitle(RequestParams::get($request, 'title', null));
                        $document->setProperty('navigation_name', 'text', RequestParams::get($request, 'name', null), false, false);
                        $document->save();
                        $success = true;

                        break;
                    case 'snippet':
                        $document = Document\Snippet::create($parentDocument->getId(), $createValues);
                        $success = true;

                        break;
                    case 'email': //ckogler
                        $document = Document\Email::create($parentDocument->getId(), $createValues);
                        $success = true;

                        break;
                    case 'link':
                        $document = Document\Link::create($parentDocument->getId(), $createValues);
                        $success = true;

                        break;
                    case 'hardlink':
                        $document = Document\Hardlink::create($parentDocument->getId(), $createValues);
                        $success = true;

                        break;
                    case 'folder':
                        $document = Document\Folder::create($parentDocument->getId(), $createValues);
                        $document->setPublished(true);

                        try {
                            $document->save();
                            $success = true;
                        } catch (Exception $e) {
                            return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
                        }

                        break;
                    default:
                        $classname = \Catlyn::getContainer()->get('catlyn.class.resolver.document')->resolve(RequestParams::get($request, 'type'));

                        if (Tool::classExists($classname)) {
                            $document = $classname::create($parentDocument->getId(), $createValues);

                            try {
                                $document->save();
                                $success = true;
                            } catch (Exception $e) {
                                return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
                            }

                            break;
                        } else {
                            Logger::debug("Unknown document type, can't add [ " . RequestParams::get($request, 'type') . ' ] ');
                        }

                        break;
                }
            } else {
                $errorMessage = "prevented adding a document because document with same path+key [ $intendedPath ] already exists";
                Logger::debug($errorMessage);
            }
        } else {
            $errorMessage = 'prevented adding a document because of missing permissions';
            Logger::debug($errorMessage);
        }

        if ($success && $document instanceof Document) {
            if ($translationsBaseDocumentId = RequestParams::get($request, 'translationsBaseDocument')) {
                $translationsBaseDocument = Document::getById((int) $translationsBaseDocumentId);

                $properties = $translationsBaseDocument->getProperties();
                $properties = array_merge($properties, $document->getProperties());
                $document->setProperties($properties);
                $document->setProperty('language', 'text', RequestParams::get($request, 'language'), false, true);
                $document->save();

                $service = new Document\Service();
                $service->addTranslation($translationsBaseDocument, $document);
            }

            return $this->adminJson([
                'success' => $success,
                'id' => $document->getId(),
                'type' => $document->getType(),
            ]);
        }

        return $this->adminJson([
            'success' => $success,
            'message' => $errorMessage,
        ]);
    }

    #[Route(path: '/delete', name: 'catlyn_admin_document_document_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request): JsonResponse
    {
        $type = RequestParams::get($request, 'type');

        if ($type === 'children') {
            $parentDocument = Document::getById((int) RequestParams::get($request, 'id'));

            $list = new Document\Listing();
            $list->setCondition('`path` LIKE ?', [$list->escapeLike($parentDocument->getRealFullPath()) . '/%']);
            $list->setLimit((int)RequestParams::get($request, 'amount'));
            $list->setOrderKey('LENGTH(`path`)', false);
            $list->setOrder('DESC');

            $documents = $list->load();

            $deletedItems = [];
            foreach ($documents as $document) {
                $deletedItems[$document->getId()] = $document->getRealFullPath();
                if ($document->isAllowed('delete') && !$document->isLocked()) {
                    $document->delete();
                }
            }

            return $this->adminJson(['success' => true, 'deleted' => $deletedItems]);
        }
        if ($id = RequestParams::get($request, 'id')) {
            $document = Document::getById((int) $id);
            if ($document && $document->isAllowed('delete')) {
                try {
                    if ($document->isLocked()) {
                        throw new Exception('prevented deleting document, because it is locked: ID: ' . $document->getId());
                    }
                    $document->delete();

                    return $this->adminJson(['success' => true]);
                } catch (Exception $e) {
                    Logger::err((string) $e);

                    return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
                }
            }
        }

        throw $this->createAccessDeniedHttpException();
    }

    /**
     *
     * @throws Exception
     * @throws RuntimeException
     */
    #[Route(path: '/update', name: 'catlyn_admin_document_document_update', methods: ['PUT'])]
    public function updateAction(Request $request): JsonResponse
    {
        $data = ['success' => false];
        $allowUpdate = true;

        $document = Document::getById((int) RequestParams::get($request, 'id'));

        $oldPath = $document->getDao()->getCurrentFullPath();
        $oldDocument = Document::getById($document->getId(), ['force' => true]);

        // this prevents the user from renaming, relocating (actions in the tree) if the newest version isn't published
        // the reason is that otherwise the content of the newer not published version will be overwritten
        if ($document instanceof Document\PageSnippet) {
            $latestVersion = $document->getLatestVersion();
            if ($latestVersion &&
                $latestVersion->getData()->getModificationDate() != $document->getModificationDate()
            ) {
                return $this->adminJson(
                    [
                        'success' => false,
                        'message' => "You can't rename or relocate if there's a newer not published version",
                    ]);
            }
        }

        if ($document->isAllowed('settings')) {
            // if the position is changed the path must be changed || also from the children
            if ($parentId = RequestParams::get($request, 'parentId')) {
                $parentDocument = Document::getById((int) $parentId);

                //check if parent is changed
                if ($document->getParentId() != $parentDocument->getId()) {
                    if (!$parentDocument->isAllowed('create')) {
                        throw new RuntimeException('Prevented moving document - no create permission on new parent.');
                    }

                    $intendedPath = $parentDocument->getRealPath();
                    $pKey = $parentDocument->getKey();
                    if (!empty($pKey)) {
                        $intendedPath .= $parentDocument->getKey() . '/';
                    }

                    $documentWithSamePath = Document::getByPath($intendedPath . $document->getKey());

                    if ($documentWithSamePath != null) {
                        $allowUpdate = false;
                    }

                    if ($document->isLocked()) {
                        $allowUpdate = false;
                    }
                }
            }

            if ($allowUpdate) {
                $blockedVars = ['controller', 'action', 'module'];

                if (!$document->isAllowed('rename') && RequestParams::get($request, 'key')) {
                    $blockedVars[] = 'key';
                    Logger::debug('prevented renaming document because of missing permissions ');
                }

                $updateData = array_merge($request->request->all(), $request->query->all());

                foreach ($updateData as $key => $value) {
                    if (!in_array($key, $blockedVars)) {
                        $document->setValue($key, $value);
                    }
                }

                $document->setUserModification($this->getAdminUser()->getId());

                try {
                    $document->save();

                    if (RequestParams::get($request, 'index') !== null) {
                        $this->updateIndexesOfDocumentSiblings($document, RequestParams::get($request, 'index'));
                    }

                    $data = [
                        'success' => true,
                        'treeData' => $this->getTreeNodeConfig($document),
                    ];
                    if ($oldPath && $oldPath != $document->getRealFullPath()) {
                        $this->firePostMoveEvent($document, $oldDocument, $oldPath);
                    }
                } catch (Exception $e) {
                    return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
                }
            } else {
                $msg = 'prevented moving document, because document with same path+key already exists' .
                    ' or the document is locked. ID: ' . $document->getId();
                Logger::debug($msg);

                return $this->adminJson(['success' => false, 'message' => $msg]);
            }
        } elseif ($document->isAllowed('rename') && RequestParams::get($request, 'key')) {
            //just rename
            try {
                $document->setKey(RequestParams::get($request, 'key'));
                $document->setUserModification($this->getAdminUser()->getId());
                $document->save();
                $data = [
                    'success' => true,
                    'treeData' => $this->getTreeNodeConfig($document),
                ];

                if ($oldPath && $oldPath != $document->getRealFullPath()) {
                    $this->firePostMoveEvent($document, $oldDocument, $oldPath);
                }
            } catch (Exception $e) {
                return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
            }
        } else {
            Logger::debug('Prevented update document, because of missing permissions.');
        }

        return $this->adminJson($data);
    }

    private function firePostMoveEvent(Document $document, Document $oldDocument, string $oldPath): void
    {
        $arguments = [
            'oldPath' => $oldPath,
            'oldDocument' => $oldDocument,
        ];
        $documentEvent = new Catlyn\Event\Model\DocumentEvent($document, $arguments);
        $this->dispatchEvent($documentEvent, Catlyn\Event\DocumentEvents::POST_MOVE_ACTION);
    }

    protected function updateIndexesOfDocumentSiblings(Document $document, int $newIndex): void
    {
        $updateLatestVersionIndex = function ($document, $newIndex) {
            if ($document instanceof Document\PageSnippet && $latestVersion = $document->getLatestVersion()) {
                $document = $latestVersion->loadData();
                $document->setIndex($newIndex);
                $latestVersion->save();
            }
        };

        // if changed the index change also all documents on the same level

        $document->saveIndex($newIndex);

        $list = new Document\Listing();
        $list->setCondition('parentId = ? AND id != ?', [$document->getParentId(), $document->getId()]);
        $list->setOrderKey('index');
        $list->setOrder('asc');
        $childrenList = $list->load();

        $count = 0;
        foreach ($childrenList as $child) {
            if ($count == $newIndex) {
                $count++;
            }
            $child->saveIndex($count);
            $updateLatestVersionIndex($child, $count);
            $count++;
        }
    }

    #[Route(path: '/doc-types', name: 'catlyn_admin_document_document_doctypesget', methods: ['GET'])]
    public function docTypesGetAction(Request $request): JsonResponse
    {
        // get list of types
        $list = new DocType\Listing();

        $docTypes = [];
        foreach ($list->getDocTypes() as $type) {
            if ($this->getAdminUser()->isAllowed($type->getId(), 'docType')) {
                $data = $type->getObjectVars();
                $data['writeable'] = $type->isWriteable();
                $docTypes[] = $data;
            }
        }

        return $this->adminJson(['data' => $docTypes, 'success' => true, 'total' => count($docTypes)]);
    }

    #[Route(path: '/doc-types', name: 'catlyn_admin_document_document_doctypes', methods: ['PUT', 'POST', 'DELETE'])]
    public function docTypesAction(Request $request): JsonResponse
    {
        if (RequestParams::get($request, 'data')) {
            $this->checkPermission('document_types');

            $data = $this->decodeJson(RequestParams::get($request, 'data'));

            if (RequestParams::get($request, 'xaction') === 'destroy') {
                $type = Document\DocType::getById($data['id']);
                if (!$type->isWriteable()) {
                    throw new ConfigWriteException();
                }
                $type->delete();

                return $this->adminJson(['success' => true, 'data' => []]);
            } elseif (RequestParams::get($request, 'xaction') === 'update') {
                // save type
                $type = Document\DocType::getById($data['id']);

                if (!$type->isWriteable()) {
                    throw new ConfigWriteException();
                }

                $type->setValues($data);
                $type->save();

                $responseData = $type->getObjectVars();
                $responseData['writeable'] = $type->isWriteable();

                return $this->adminJson(['data' => $responseData, 'success' => true]);
            } elseif (RequestParams::get($request, 'xaction') === 'create') {
                if (!(new DocType())->isWriteable()) {
                    throw new ConfigWriteException();
                }

                unset($data['id']);

                // save type
                $type = Document\DocType::create();
                $type->setValues($data);

                $type->save();

                $responseData = $type->getObjectVars();
                $responseData['writeable'] = $type->isWriteable();

                return $this->adminJson(['data' => $responseData, 'success' => true]);
            }
        }

        return $this->adminJson(false);
    }

    /**
     *
     * @throws BadRequestHttpException If type is invalid
     */
    #[Route(path: '/get-doc-types', name: 'catlyn_admin_document_document_getdoctypes', methods: ['GET'])]
    public function getDocTypesAction(Request $request): JsonResponse
    {
        $list = new DocType\Listing();
        if ($type = RequestParams::get($request, 'type')) {
            if (!Document\Service::isValidType($type)) {
                throw new BadRequestHttpException('Invalid type: ' . $type);
            }
            $list->setFilter(static function (DocType $docType) use ($type) {
                return $docType->getType() === $type;
            });
        }

        $docTypes = [];
        foreach ($list->getDocTypes() as $type) {
            $docTypes[] = $type->getObjectVars();
        }

        return $this->adminJson(['docTypes' => $docTypes]);
    }

    #[Route(path: '/version-to-session', name: 'catlyn_admin_document_document_versiontosession', methods: ['POST'])]
    public function versionToSessionAction(Request $request): Response
    {
        $id = (int)RequestParams::get($request, 'id');
        $version = Version::getById($id);
        $document = $version?->loadData();
        if (!$document) {
            throw $this->createNotFoundException('Version with id [' . $id . "] doesn't exist");
        }
        Document\Service::saveElementToSession($document, $request->getSession()->getId());

        return new Response();
    }

    #[Route(path: '/publish-version', name: 'catlyn_admin_document_document_publishversion', methods: ['POST'])]
    public function publishVersionAction(Request $request): JsonResponse
    {
        $this->versionToSessionAction($request);

        $id = (int)RequestParams::get($request, 'id');
        $version = Version::getById($id);
        $document = $version?->loadData();
        if (!$document) {
            throw $this->createNotFoundException('Version with id [' . $id . "] doesn't exist");
        }

        $currentDocument = Document::getById($document->getId());
        if ($currentDocument->isAllowed('publish')) {
            $document->setPublished(true);

            try {
                $document->setKey($currentDocument->getKey());
                $document->setPath($currentDocument->getRealPath());
                $document->setUserModification($this->getAdminUser()->getId());

                $document->save();
            } catch (Exception $e) {
                return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        $treeData = [];
        $this->addAdminStyle($document, ElementAdminStyleEvent::CONTEXT_EDITOR, $treeData);

        return $this->adminJson(['success' => true, 'treeData' => $treeData]);
    }

    #[Route(path: '/update-site', name: 'catlyn_admin_document_document_updatesite', methods: ['PUT'])]
    public function updateSiteAction(Request $request): JsonResponse
    {
        $domains = $request->request->getString('domains');
        $domains = str_replace(' ', '', $domains);
        $domains = $domains ? explode("\n", $domains) : [];

        if (!$site = Site::getByRootId($request->request->getInt('id'))) {
            $site = Site::create([
                'rootId' => $request->request->getInt('id'),
            ]);
        }

        $localizedErrorDocuments = [];
        $validLanguages = Tool::getValidLanguages();

        foreach ($validLanguages as $language) {
            // localized error pages
            $requestValue = $request->request->get('errorDocument_localized_' . $language);

            if (isset($requestValue)) {
                $localizedErrorDocuments[$language] = $requestValue;
            }
        }

        $site->setDomains($domains);
        $site->setMainDomain($request->request->getString('mainDomain'));
        $site->setErrorDocument($request->request->getString('errorDocument'));
        $site->setLocalizedErrorDocuments($localizedErrorDocuments);
        $site->setRedirectToMainDomain($request->request->getBoolean('redirectToMainDomain'));
        $site->save();

        $site->setRootDocument(null); // do not send the document to the frontend

        return $this->adminJson($site->getObjectVars());
    }

    #[Route(path: '/remove-site', name: 'catlyn_admin_document_document_removesite', methods: ['DELETE'])]
    public function removeSiteAction(Request $request): JsonResponse
    {
        $site = Site::getByRootId((int)RequestParams::get($request, 'id'));
        $site->delete();

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/copy-info', name: 'catlyn_admin_document_document_copyinfo', methods: ['GET'])]
    public function copyInfoAction(Request $request): JsonResponse
    {
        $transactionId = time();
        $pasteJobs = [];

        Session::useBag($request->getSession(), function (AttributeBagInterface $session) use ($transactionId) {
            $session->set((string) $transactionId, ['idMapping' => []]);
        }, 'catlyn_copy');

        if (RequestParams::get($request, 'type') == 'recursive' || RequestParams::get($request, 'type') == 'recursive-update-references') {
            $document = Document::getById((int) RequestParams::get($request, 'sourceId'));

            // first of all the new parent
            $pasteJobs[] = [[
                'url' => $this->generateUrl('catlyn_admin_document_document_copy'),
                'method' => 'POST',
                'params' => [
                    'sourceId' => RequestParams::get($request, 'sourceId'),
                    'targetId' => RequestParams::get($request, 'targetId'),
                    'type' => 'child',
                    'language' => RequestParams::get($request, 'language'),
                    'enableInheritance' => RequestParams::get($request, 'enableInheritance'),
                    'transactionId' => $transactionId,
                    'saveParentId' => true,
                    'resetIndex' => true,
                ],
            ]];

            $childIds = [];
            if ($document->hasChildren()) {
                // get amount of children
                $list = new Document\Listing();
                $list->setCondition('`path` LIKE ?', [$list->escapeLike($document->getRealFullPath()) . '/%']);
                $list->setOrderKey('LENGTH(`path`)', false);
                $list->setOrder('ASC');
                $childIds = $list->loadIdList();

                if (count($childIds) > 0) {
                    foreach ($childIds as $id) {
                        $pasteJobs[] = [[
                            'url' => $this->generateUrl('catlyn_admin_document_document_copy'),
                            'method' => 'POST',
                            'params' => [
                                'sourceId' => $id,
                                'targetParentId' => RequestParams::get($request, 'targetId'),
                                'sourceParentId' => RequestParams::get($request, 'sourceId'),
                                'type' => 'child',
                                'language' => RequestParams::get($request, 'language'),
                                'enableInheritance' => RequestParams::get($request, 'enableInheritance'),
                                'transactionId' => $transactionId,
                            ],
                        ]];
                    }
                }
            }

            // add id-rewrite steps
            if (RequestParams::get($request, 'type') == 'recursive-update-references') {
                for ($i = 0; $i < (count($childIds) + 1); $i++) {
                    $pasteJobs[] = [[
                        'url' => $this->generateUrl('catlyn_admin_document_document_copyrewriteids'),
                        'method' => 'PUT',
                        'params' => [
                            'transactionId' => $transactionId,
                            'enableInheritance' => RequestParams::get($request, 'enableInheritance'),
                            '_dc' => uniqid(),
                        ],
                    ]];
                }
            }
        } elseif (RequestParams::get($request, 'type') == 'child' || RequestParams::get($request, 'type') == 'replace') {
            // the object itself is the last one
            $pasteJobs[] = [[
                'url' => $this->generateUrl('catlyn_admin_document_document_copy'),
                'method' => 'POST',
                'params' => [
                    'sourceId' => RequestParams::get($request, 'sourceId'),
                    'targetId' => RequestParams::get($request, 'targetId'),
                    'type' => RequestParams::get($request, 'type'),
                    'language' => RequestParams::get($request, 'language'),
                    'enableInheritance' => RequestParams::get($request, 'enableInheritance'),
                    'transactionId' => $transactionId,
                    'resetIndex' => (RequestParams::get($request, 'type') == 'child'),
                ],
            ]];
        }

        return $this->adminJson([
            'pastejobs' => $pasteJobs,
        ]);
    }

    #[Route(path: '/copy-rewrite-ids', name: 'catlyn_admin_document_document_copyrewriteids', methods: ['PUT'])]
    public function copyRewriteIdsAction(Request $request): JsonResponse
    {
        $transactionId = RequestParams::get($request, 'transactionId');

        $idStore = Session::useBag($request->getSession(), function (AttributeBagInterface $session) use ($transactionId) {
            return $session->get($transactionId);
        }, 'catlyn_copy');

        if (!array_key_exists('rewrite-stack', $idStore)) {
            $idStore['rewrite-stack'] = array_values($idStore['idMapping']);
        }

        $id = array_shift($idStore['rewrite-stack']);
        $document = Document::getById($id);

        if ($document) {
            // create rewriteIds() config parameter
            $rewriteConfig = ['document' => $idStore['idMapping']];

            $document = Document\Service::rewriteIds($document, $rewriteConfig, [
                'enableInheritance' => (RequestParams::get($request, 'enableInheritance') == 'true') ? true : false,
            ]);

            $document->setUserModification($this->getAdminUser()->getId());
            $document->save();
        }

        // write the store back to the session
        Session::useBag($request->getSession(), function (AttributeBagInterface $session) use ($transactionId, $idStore) {
            $session->set($transactionId, $idStore);
        }, 'catlyn_copy');

        return $this->adminJson([
            'success' => true,
            'id' => $id,
        ]);
    }

    #[Route(path: '/copy', name: 'catlyn_admin_document_document_copy', methods: ['POST'])]
    public function copyAction(Request $request): JsonResponse
    {
        $success = false;
        $sourceId = (int)RequestParams::get($request, 'sourceId');
        $source = Document::getById($sourceId);
        $session = Session::getSessionBag($request->getSession(), 'catlyn_copy');

        $targetId = (int)RequestParams::get($request, 'targetId');

        $sessionBag = $session->get(RequestParams::get($request, 'transactionId'));

        if (RequestParams::get($request, 'targetParentId')) {
            $sourceParent = Document::getById((int) RequestParams::get($request, 'sourceParentId'));

            // this is because the key can get the prefix "_copy" if the target does already exists
            if ($sessionBag['parentId']) {
                $targetParent = Document::getById($sessionBag['parentId']);
            } else {
                $targetParent = Document::getById((int) RequestParams::get($request, 'targetParentId'));
            }

            $targetPath = preg_replace('@^' . $sourceParent->getRealFullPath() . '@', $targetParent . '/', $source->getRealPath());
            $target = Document::getByPath($targetPath);
        } else {
            $target = Document::getById($targetId);
        }

        if ($target instanceof Document) {
            if ($target->isAllowed('create')) {
                if ($source != null) {
                    if ($source instanceof Document\PageSnippet && $latestVersion = $source->getLatestVersion()) {
                        $source = $latestVersion->loadData();
                        $source->setPublished(false); //as latest version is used which is not published
                    }

                    if (RequestParams::get($request, 'type') == 'child') {
                        $enableInheritance = (RequestParams::get($request, 'enableInheritance') == 'true') ? true : false;

                        $language = (string) $request->request->get('language') ?: null;
                        if ($language && !Tool::isValidLanguage($language)) {
                            throw new BadRequestHttpException('Invalid language: ' . $language);
                        }

                        $resetIndex = (RequestParams::get($request, 'resetIndex') == 'true') ? true : false;

                        $newDocument = $this->_documentService->copyAsChild($target, $source, $enableInheritance, $resetIndex, $language);

                        $sessionBag['idMapping'][(int)$source->getId()] = (int)$newDocument->getId();

                        // this is because the key can get the prefix "_copy" if the target does already exists
                        if (RequestParams::get($request, 'saveParentId')) {
                            $sessionBag['parentId'] = $newDocument->getId();
                        }
                        $session->set(RequestParams::get($request, 'transactionId'), $sessionBag);
                    } elseif (RequestParams::get($request, 'type') == 'replace') {
                        $this->_documentService->copyContents($target, $source);
                    }

                    $success = true;
                } else {
                    Logger::error('prevended copy/paste because document with same path+key already exists in this location');
                }
            } else {
                Logger::error('could not execute copy/paste because of missing permissions on target [ ' . $targetId . ' ]');

                throw $this->createAccessDeniedHttpException();
            }
        }

        return $this->adminJson(['success' => $success]);
    }

    #[Route(path: '/diff-versions/from/{from}/to/{to}', name: 'catlyn_admin_document_document_diffversions', requirements: ['from' => '\d+', 'to' => '\d+'], methods: ['GET'])]
    public function diffVersionsAction(
        Request $request,
        int $from,
        int $to,
        DocumentRendererInterface $documentRenderer,
        RouterInterface $router
    ): Response {
        // return with error if prerequisites do not match
        if (!HtmlToImage::isSupported() || !class_exists('Imagick')) {
            return $this->render('@CatlynAdmin/admin/document/document/diff_versions_unsupported.html.twig');
        }

        $versionFrom = Version::getById($from);
        $docFrom = $versionFrom?->loadData();

        if (!$docFrom) {
            throw $this->createNotFoundException('Version with id [' . $from . "] doesn't exist");
        }

        $versionTo = Version::getById($to);
        $docTo = $versionTo?->loadData();

        if (!$docTo) {
            throw $this->createNotFoundException('Version with id [' . $to . "] doesn't exist");
        }

        $comparisonId = uniqid(date('Y-m-d') . '-', true);
        $tempFileTemplate = CATLYN_SYSTEM_TEMP_DIRECTORY . '/version-diff-tmp-' . $comparisonId . '-%s.%s';
        $fromImageFile = sprintf($tempFileTemplate, 'from', 'png');
        $toImageFile = sprintf($tempFileTemplate, 'to', 'png');
        $fromHtmlFile = sprintf($tempFileTemplate, 'from', 'html');
        $toHtmlFile = sprintf($tempFileTemplate, 'to', 'html');

        $viewParams = [];

        $docContentFrom = $documentRenderer->render($docFrom);
        $docContentTo = $documentRenderer->render($docTo);

        file_put_contents($fromHtmlFile, $docContentFrom);
        file_put_contents($toHtmlFile, $docContentTo);

        $prefix = Config::getSystemConfiguration('documents')['preview_url_prefix'];
        if (empty($prefix)) {
            $prefix = $request->getSchemeAndHttpHost();
        }

        try {
            HtmlToImage::convert($prefix . $router->generate('catlyn_admin_document_document_diff_versions_html', ['id' => basename($fromHtmlFile)]), $fromImageFile);
            HtmlToImage::convert($prefix . $router->generate('catlyn_admin_document_document_diff_versions_html', ['id' => basename($toHtmlFile)]), $toImageFile);
        } finally {
            unlink($fromHtmlFile);
            unlink($toHtmlFile);
        }

        $image1 = new Imagick($fromImageFile);
        $image2 = new Imagick($toImageFile);

        if ($image1->getImageWidth() == $image2->getImageWidth() && $image1->getImageHeight() == $image2->getImageHeight()) {
            $result = $image1->compareImages($image2, Imagick::METRIC_MEANSQUAREERROR);
            $result[0]->setImageFormat('png');

            $viewParams['image'] = base64_encode($result[0]->getImageBlob());

            $result[0]->clear();
            $result[0]->destroy();

        } else {
            $viewParams['image1'] = base64_encode(file_get_contents($fromImageFile));
            $viewParams['image2'] = base64_encode(file_get_contents($toImageFile));
        }

        // cleanup
        $image1->clear();
        $image1->destroy();
        $image2->clear();
        $image2->destroy();

        unlink($fromImageFile);
        unlink($toImageFile);

        return $this->render('@CatlynAdmin/admin/document/document/diff_versions.html.twig', $viewParams);
    }

    public function diffVersionsHtmlAction(Request $request): BinaryFileResponse
    {
        $file = CATLYN_SYSTEM_TEMP_DIRECTORY . '/' . basename(RequestParams::get($request, 'id'));
        if (file_exists($file)) {
            $response = new BinaryFileResponse($file);

            return $response;
        }

        throw $this->createNotFoundException('Version diff file not found');
    }

    #[Route(path: '/get-id-for-path', name: 'catlyn_admin_document_document_getidforpath', methods: ['GET'])]
    public function getIdForPathAction(Request $request): JsonResponse
    {
        if ($doc = Document::getByPath(RequestParams::get($request, 'path'))) {
            return $this->adminJson([
                'id' => $doc->getId(),
                'type' => $doc->getType(),
            ]);
        } else {
            return $this->adminJson(false);
        }
    }

    #[Route(path: '/language-tree', name: 'catlyn_admin_document_document_languagetree', methods: ['GET'])]
    public function languageTreeAction(Request $request): JsonResponse
    {
        $document = Document::getById((int) $request->query->get('node'));

        $languages = explode(',', RequestParams::get($request, 'languages'));

        $result = [];
        foreach ($document->getChildren() as $child) {
            $result[] = $this->getTranslationTreeNodeConfig($child, $languages);
        }

        return $this->adminJson($result);
    }

    /**
     *
     * @throws Exception
     */
    #[Route(path: '/language-tree-root', name: 'catlyn_admin_document_document_languagetreeroot', methods: ['GET'])]
    public function languageTreeRootAction(Request $request): JsonResponse
    {
        $document = Document::getById((int) $request->query->get('id'));

        if (!$document) {
            return $this->adminJson([
                'success' => false,
            ]);
        }
        $service = new Document\Service();

        $locales = Tool::getSupportedLocales();

        $lang = $document->getProperty('language');

        $columns = [
            [
                'xtype' => 'treecolumn',
                'text' => $lang ? $locales[$lang] : '',
                'dataIndex' => 'text',
                'cls' => $lang ? 'x-column-header_' . strtolower($lang) : null,
                'width' => 300,
                'sortable' => false,
            ],
        ];

        $translations = $service->getTranslations($document);

        $combinedTranslations = $translations;

        if ($parentDocument = $document->getParent()) {
            $parentTranslations = $service->getTranslations($parentDocument);
            foreach ($parentTranslations as $language => $languageDocumentId) {
                $combinedTranslations[$language] = $translations[$language] ?? $languageDocumentId;
            }
        }

        foreach ($combinedTranslations as $language => $languageDocumentId) {
            $languageDocument = Document::getById($languageDocumentId);

            if ($languageDocument && $languageDocument->isAllowed('list') && $language != $document->getProperty('language')) {
                $columns[] = [
                    'text' => $locales[$language],
                    'dataIndex' => $language,
                    'cls' => 'x-column-header_' . strtolower($language),
                    'width' => 300,
                    'sortable' => false,
                ];
            }
        }

        return $this->adminJson([
            'root' => $this->getTranslationTreeNodeConfig($document, array_keys($translations), $translations),
            'columns' => $columns,
            'languages' => array_keys($translations),
        ]);
    }

    private function getTranslationTreeNodeConfig(Document $document, array $languages, ?array $translations = null): array
    {
        $service = new Document\Service();

        $config = $this->elementService->getElementTreeNodeConfig($document);

        $translations = is_null($translations) ? $service->getTranslations($document) : $translations;

        foreach ($languages as $language) {
            if ($languageDocument = $translations[$language] ?? false) {
                $languageDocument = Document::getById($languageDocument);
                $config[$language] = [
                    'text' => $languageDocument->getKey(),
                    'id' => $languageDocument->getId(),
                    'type' => $languageDocument->getType(),
                    'fullPath' => $languageDocument->getFullPath(),
                    'published' => $languageDocument->getPublished(),
                    'itemType' => 'document',
                    'permissions' => $languageDocument->getUserPermissions($this->getAdminUser()),
                ];
            } elseif (!$document instanceof Document\Folder) {
                $config[$language] = [
                    'text' => '--',
                    'itemType' => 'empty',
                ];
            }
        }

        return $config;
    }

    #[Route(path: '/convert', name: 'catlyn_admin_document_document_convert', methods: ['PUT'])]
    public function convertAction(Request $request): JsonResponse
    {
        $document = Document::getById((int) RequestParams::get($request, 'id'));
        if (!$document) {
            throw $this->createNotFoundException();
        }

        $type = RequestParams::get($request, 'type');
        $class = '\\Catlyn\\Model\\Document\\' . ucfirst($type);
        if (Tool::classExists($class)) {
            $new = new $class;

            // overwrite internal store to avoid "duplicate full path" error
            RuntimeCache::set('document_' . $document->getId(), $new);

            $props = $document->getObjectVars();
            foreach ($props as $name => $value) {
                if (in_array($name, ['children', 'siblings', 'scheduledTasks', 'controller', 'template'])) {
                    continue;
                }
                $new->setValue($name, $value);
            }

            if ($type == 'hardlink' || $type == 'folder') {
                // remove navigation settings
                foreach (['name', 'title', 'target', 'exclude', 'class', 'anchor', 'parameters', 'relation', 'accesskey', 'tabindex'] as $propertyName) {
                    $new->removeProperty('navigation_' . $propertyName);
                }
            }

            $new->setType($type);
            $new->save();
        }

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/translation-determine-parent', name: 'catlyn_admin_document_document_translationdetermineparent', methods: ['GET'])]
    public function translationDetermineParentAction(Request $request): JsonResponse
    {
        $success = false;
        $targetDocument = null;

        $document = Document::getById((int) RequestParams::get($request, 'id'));
        if ($document) {
            $service = new Document\Service();
            $document = $document->getId() === 1 ? $document : $document->getParent();

            $translations = $service->getTranslations($document);
            if (isset($translations[RequestParams::get($request, 'language')])) {
                $targetDocument = Document::getById($translations[RequestParams::get($request, 'language')]);
                $success = true;
            }
        }

        return $this->adminJson([
            'success' => $success,
            'targetPath' => $targetDocument ? $targetDocument->getRealFullPath() : null,
            'targetId' => $targetDocument ? $targetDocument->getid() : null,
        ]);
    }

    #[Route(path: '/translation-add', name: 'catlyn_admin_document_document_translationadd', methods: ['POST'])]
    public function translationAddAction(Request $request): JsonResponse
    {
        $sourceDocument = Document::getById((int) RequestParams::get($request, 'sourceId'));
        $targetDocument = Document::getByPath(RequestParams::get($request, 'targetPath'));

        if ($sourceDocument && $targetDocument) {
            if (empty($sourceDocument->getProperty('language'))) {
                throw new Exception(sprintf('Source Document(ID:%s) Language(Properties) missing', $sourceDocument->getId()));
            }

            if (empty($targetDocument->getProperty('language'))) {
                throw new Exception(sprintf('Target Document(ID:%s) Language(Properties) missing', $sourceDocument->getId()));
            }

            $service = new Document\Service;
            if ($service->getTranslationSourceId($targetDocument) != $targetDocument->getId()) {
                throw new Exception('Target Document already linked to Source Document ID('.$service->getTranslationSourceId($targetDocument).'). Please unlink existing relation first.');
            }
            $service->addTranslation($sourceDocument, $targetDocument);
        }

        return $this->adminJson([
            'success' => true,
        ]);
    }

    #[Route(path: '/translation-remove', name: 'catlyn_admin_document_document_translationremove', methods: ['DELETE'])]
    public function translationRemoveAction(Request $request): JsonResponse
    {
        $sourceDocument = Document::getById((int) RequestParams::get($request, 'sourceId'));
        $targetDocument = Document::getById((int) RequestParams::get($request, 'targetId'));
        if ($sourceDocument && $targetDocument) {
            $service = new Document\Service;
            $service->removeTranslationLink($sourceDocument, $targetDocument);
        }

        return $this->adminJson([
            'success' => true,
        ]);
    }

    #[Route(path: '/translation-check-language', name: 'catlyn_admin_document_document_translationchecklanguage', methods: ['GET'])]
    public function translationCheckLanguageAction(Request $request): JsonResponse
    {
        $success = false;
        $language = null;
        $translationLinks = null;

        $document = Document::getByPath(RequestParams::get($request, 'path'));
        if ($document) {
            $language = $document->getProperty('language');
            if ($language) {
                $success = true;
            }

            //check if document is already linked to other langauges
            $translationLinks = array_keys($this->_documentService->getTranslations($document));
        }

        return $this->adminJson([
            'success' => $success,
            'language' => $language,
            'translationLinks' => $translationLinks,
        ]);
    }

    public function onKernelControllerEvent(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        // check permissions
        $this->checkActionPermission($event, 'documents', ['docTypesGetAction', 'diffVersionsHtmlAction']);

        $this->_documentService = new Document\Service($this->getAdminUser());
    }

    public function getTreeNodeConfig(ElementInterface $element): array
    {
        return $this->elementService->getElementTreeNodeConfig($element);
    }
}
