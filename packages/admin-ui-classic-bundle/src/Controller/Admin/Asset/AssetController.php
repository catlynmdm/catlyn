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

namespace Catlyn\Bundle\AdminBundle\Controller\Admin\Asset;

use Catlyn\Http\RequestParams;
use function is_callable;
use Catlyn\Bundle\AdminBundle\Controller\Admin\ElementControllerBase;
use Catlyn\Bundle\AdminBundle\Controller\Traits\AdminStyleTrait;
use Catlyn\Bundle\AdminBundle\Controller\Traits\ApplySchedulerDataTrait;
use Catlyn\Bundle\AdminBundle\Controller\Traits\UserNameTrait;
use Catlyn\Bundle\AdminBundle\Event\AdminEvents;
use Catlyn\Bundle\AdminBundle\Event\ElementAdminStyleEvent;
use Catlyn\Bundle\AdminBundle\Helper\GridHelperService;
use Catlyn\Bundle\AdminBundle\Security\CsrfProtectionHandler;
use Catlyn\Bundle\AdminBundle\Service\GridData;
use Catlyn\Config;
use Catlyn\Controller\KernelControllerEventInterface;
use Catlyn\Controller\Traits\ElementEditLockHelperTrait;
use Catlyn\Db\Helper;
use Catlyn\Event\AssetEvents;
use Catlyn\Event\Model\Asset\ResolveUploadTargetEvent;
use Catlyn\File;
use Catlyn\Loader\ImplementationLoader\Exception\UnsupportedException;
use Catlyn\Logger;
use Catlyn\Messenger\AssetPreviewImageMessage;
use Catlyn\Messenger\AssetUpdateTasksMessage;
use Catlyn\Model;
use Catlyn\Model\Asset;
use Catlyn\Model\Asset\Enum\PdfScanStatus;
use Catlyn\Model\DataObject\ClassDefinition\Data\ManyToManyRelation;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\Element;
use Catlyn\Model\Element\ElementInterface;
use Catlyn\Model\Element\ValidationException;
use Catlyn\Model\Metadata;
use Catlyn\Model\Schedule\Task;
use Catlyn\Tool;
use RuntimeException;
use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Mime\MimeTypes;
use Symfony\Component\Process\Process;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\CoreExtension;

/**
 *
 * @internal
 */
#[Route(path: '/asset')]
class AssetController extends ElementControllerBase implements KernelControllerEventInterface
{
    use AdminStyleTrait;
    use ElementEditLockHelperTrait;
    use ApplySchedulerDataTrait;
    use UserNameTrait;

    final const PDF_MIMETYPE =  'application/pdf';

    protected Asset\Service $_assetService;

    #[Route(path: '/tree-get-root', name: 'catlyn_admin_asset_treegetroot', methods: ['GET'])]
    public function treeGetRootAction(Request $request): JsonResponse
    {
        return parent::treeGetRootAction($request);
    }

    #[Route(path: '/delete-info', name: 'catlyn_admin_asset_deleteinfo', methods: ['GET'])]
    public function deleteInfoAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        return parent::deleteInfoAction($request, $eventDispatcher);
    }

    #[Route(path: '/get-data-by-id', name: 'catlyn_admin_asset_getdatabyid', methods: ['GET'])]
    public function getDataByIdAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $assetId = $request->query->getInt('id');
        $type = $request->query->get('type');

        $asset = Asset::getById($assetId);
        if (!$asset instanceof Asset) {
            return $this->adminJson(['success' => false, 'message' => "asset doesn't exist"]);
        }

        // check for lock on non-folder items only.
        if ($type !== 'folder' && ($asset->isAllowed('publish') || $asset->isAllowed('delete'))) {
            if (Element\Editlock::isLocked($assetId, 'asset', $request->getSession()->getId())) {
                return $this->getEditLockResponse($assetId, 'asset');
            }

            Element\Editlock::lock($assetId, 'asset', $request->getSession()->getId());
        }

        $asset = clone $asset;
        $asset->setParent(null);

        $asset->setStream(null);
        $data = $asset->getObjectVars();
        $data['locked'] = $asset->isLocked();

        if ($asset instanceof Asset\Text) {
            if ($asset->getFileSize() < 2000000) {
                // it doesn't make sense to show a preview for files bigger than 2MB
                $text = $asset->getData();
                $data['data'] = is_string($text) ? Tool\Text::toUtf8($text) : $text;
            } else {
                $data['data'] = false;
            }
        } elseif ($asset instanceof Asset\Document) {
            $data['pdfPreviewAvailable'] = (bool)$this->getDocumentPreviewPdf($asset);
        } elseif ($asset instanceof Asset\Video) {
            $videoInfo = [];

            if (\Catlyn\Video::isAvailable()) {
                $config = Asset\Video\Thumbnail\Config::getPreviewConfig();
                $thumbnail = $asset->getThumbnail($config, ['mp4']);
                if ($thumbnail) {
                    if ($thumbnail['status'] == 'finished') {
                        $videoInfo['previewUrl'] = $thumbnail['formats']['mp4'];
                        $videoInfo['width'] = $asset->getWidth();
                        $videoInfo['height'] = $asset->getHeight();

                        $metaData = $asset->getSphericalMetaData();
                        if (isset($metaData['ProjectionType']) && strtolower($metaData['ProjectionType']) == 'equirectangular') {
                            $videoInfo['isVrVideo'] = true;
                        }
                    }
                }
            }

            $data['videoInfo'] = $videoInfo;
        } elseif ($asset instanceof Asset\Image) {
            $imageInfo = [];

            $previewUrl = $this->generateUrl('catlyn_admin_asset_getimagethumbnail', [
                'id' => $asset->getId(),
                'treepreview' => true,
                '_dc' => time(),
            ]);

            if ($asset->isAnimated()) {
                $previewUrl = $this->generateUrl('catlyn_admin_asset_getasset', [
                    'id' => $asset->getId(),
                    '_dc' => time(),
                ]);
            }

            $imageInfo['previewUrl'] = $previewUrl;

            if ($asset->getWidth() && $asset->getHeight()) {
                $imageInfo['dimensions'] = [];
                $imageInfo['dimensions']['width'] = $asset->getWidth();
                $imageInfo['dimensions']['height'] = $asset->getHeight();
            }

            $imageInfo['exiftoolAvailable'] = (bool)\Catlyn\Tool\Console::getExecutable('exiftool');

            if (!$asset->getEmbeddedMetaData(false)) {
                $asset->getEmbeddedMetaData(true, false); // read Exif, IPTC and XPM like in the old days ...
            }

            $data['imageInfo'] = $imageInfo;
        }

        $predefinedMetaData = Metadata\Predefined\Listing::getByTargetType('asset', [$asset->getType()]);
        $predefinedMetaDataGroups = [];
        /** @var Metadata\Predefined $item */
        foreach ($predefinedMetaData as $item) {
            if ($item->getGroup()) {
                $predefinedMetaDataGroups[$item->getGroup()] = true;
            }
        }
        $data['predefinedMetaDataGroups'] = array_keys($predefinedMetaDataGroups);
        $data['properties'] = Element\Service::minimizePropertiesForEditmode($asset->getProperties());
        $data['metadata'] = Asset\Service::expandMetadataForEditmode($asset->getMetadata());
        $data['versionDate'] = $asset->getModificationDate();
        $data['filesizeFormatted'] = $asset->getFileSize(true);
        $data['filesize'] = $asset->getFileSize();
        $data['fileExtension'] = pathinfo($asset->getFilename(), PATHINFO_EXTENSION);
        $data['idPath'] = Element\Service::getIdPath($asset);
        $data['userPermissions'] = $asset->getUserPermissions($this->getAdminUser());
        $frontendPath = $asset->getFrontendFullPath();
        $data['url'] = preg_match('/^http(s)?:\\/\\/.+/', $frontendPath) ?
            $frontendPath :
            $request->getSchemeAndHttpHost() . $frontendPath;

        $data['scheduledTasks'] = array_map(
            static function (Task $task) {
                return $task->getObjectVars();
            },
            $asset->getScheduledTasks()
        );

        $userOwnerName = $this->getUserName($asset->getUserOwner());
        $userModificationName = ($asset->getUserOwner() == $asset->getUserModification()) ? $userOwnerName : $this->getUserName($asset->getUserModification());
        $data['userOwnerUsername'] = $userOwnerName['userName'];
        $data['userOwnerFullname'] = $userOwnerName['fullName'];
        $data['userModificationUsername'] = $userModificationName['userName'];
        $data['userModificationFullname'] = $userModificationName['fullName'];

        $this->addAdminStyle($asset, ElementAdminStyleEvent::CONTEXT_EDITOR, $data);

        $data['php'] = [
            'classes' => array_merge([get_class($asset)], array_values(class_parents($asset))),
            'interfaces' => array_values(class_implements($asset)),
        ];

        $event = new GenericEvent($this, [
            'data' => $data,
            'asset' => $asset,
        ]);
        $eventDispatcher->dispatch($event, AdminEvents::ASSET_GET_PRE_SEND_DATA);
        $data = $event->getArgument('data');

        if ($asset->isAllowed('view')) {
            return $this->adminJson($data);
        }

        throw $this->createAccessDeniedHttpException();
    }

    #[Route(path: '/tree-get-children-by-id', name: 'catlyn_admin_asset_treegetchildrenbyid', methods: ['GET'])]
    public function treeGetChildrenByIdAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $allParams = array_merge($request->request->all(), $request->query->all());

        $assets = [];
        $cv = [];
        $asset = Asset::getById((int) $allParams['node']);

        $filter = RequestParams::get($request, 'filter');
        $limit = (int)$allParams['limit'];
        if (!is_null($filter)) {
            if (substr($filter, -1) != '*') {
                $filter .= '*';
            }
            $filter = str_replace('*', '%', $filter);

            $limit = 100;
            $offset = 0;
        } elseif (!$allParams['limit']) {
            $limit = 100000000;
        }

        $offset = isset($allParams['start']) ? (int)$allParams['start'] : 0;

        $filteredTotalCount = 0;

        if ($asset->hasChildren()) {
            if ($allParams['view']) {
                $cv = $this->elementService->getCustomViewById($allParams['view']);
            }

            // get assets
            $childrenList = new Asset\Listing();
            $childrenList->addConditionParam('parentId = ?', [$asset->getId()]);
            $childrenList->filterAccessibleByUser($this->getAdminUser(), $asset);

            if (!is_null($filter)) {
                $childrenList->addConditionParam('CAST(assets.filename AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci LIKE ?', [$filter]);
            }

            $childrenList->setLimit($limit);
            $childrenList->setOffset($offset);
            $childrenList->setOrderKey("FIELD(assets.type, 'folder') DESC, CAST(assets.filename AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci ASC", false);

            \Catlyn\Model\Element\Service::addTreeFilterJoins($cv, $childrenList);

            $beforeListLoadEvent = new GenericEvent($this, [
                'list' => $childrenList,
                'context' => $allParams,
            ]);
            $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::ASSET_LIST_BEFORE_LIST_LOAD);
            /** @var Asset\Listing $childrenList */
            $childrenList = $beforeListLoadEvent->getArgument('list');

            $children = $childrenList->load();

            $filteredTotalCount = $childrenList->getTotalCount();

            foreach ($children as $childAsset) {
                $assetTreeNode = $this->getTreeNodeConfig($childAsset);
                if ($assetTreeNode['permissions']['list'] == 1) {
                    $assets[] = $assetTreeNode;
                }
            }
        }

        //Hook for modifying return value - e.g. for changing permissions based on asset data
        $event = new GenericEvent($this, [
            'assets' => $assets,
        ]);
        $eventDispatcher->dispatch($event, AdminEvents::ASSET_TREE_GET_CHILDREN_BY_ID_PRE_SEND_DATA);
        $assets = $event->getArgument('assets');

        if ($allParams['limit']) {
            return $this->adminJson([
                'offset' => $offset,
                'limit' => $limit,
                'total' => $asset->getChildAmount($this->getAdminUser()),
                'overflow' => !is_null($filter) && ($filteredTotalCount > $limit),
                'nodes' => $assets,
                'filter' => RequestParams::get($request, 'filter') ? RequestParams::get($request, 'filter') : '',
                'inSearch' => (int)RequestParams::get($request, 'inSearch'),
            ]);
        } else {
            return $this->adminJson($assets);
        }
    }

    #[Route(path: '/add-asset', name: 'catlyn_admin_asset_addasset', methods: ['POST'])]
    public function addAssetAction(Request $request, Config $config): JsonResponse
    {
        try {
            $res = $this->addAsset($request, $config);

            $response = [
                'success' => $res['success'],
            ];

            if ($res['success']) {
                $response['asset'] = [
                    'id' => $res['asset']->getId(),
                    'path' => $res['asset']->getFullPath(),
                    'type' => $res['asset']->getType(),
                ];
            }

            return $this->adminJson($response);
        } catch (\Exception $e) {
            return $this->adminJson([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    #[Route(path: '/add-asset-compatibility', name: 'catlyn_admin_asset_addassetcompatibility', methods: ['POST'])]
    public function addAssetCompatibilityAction(Request $request, Config $config): JsonResponse
    {
        try {
            // this is a special action for the compatibility mode upload (without flash)
            $res = $this->addAsset($request, $config);

            $response = $this->adminJson([
                'success' => $res['success'],
                'msg' => $res['success'] ? 'Success' : 'Error',
                'id' => $res['asset'] ? $res['asset']->getId() : null,
                'fullpath' => $res['asset'] ? $res['asset']->getRealFullPath() : null,
                'type' => $res['asset'] ? $res['asset']->getType() : null,
            ]);
            $response->headers->set('Content-Type', 'text/html');

            return $response;
        } catch (\Exception $e) {
            return $this->adminJson([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/exists', name: 'catlyn_admin_asset_exists', methods: ['GET'])]
    public function existsAction(Request $request): JsonResponse
    {
        $parentAsset = \Catlyn\Model\Asset::getById((int)RequestParams::get($request, 'parentId'));

        $dir = RequestParams::get($request, 'dir', '');
        if ($dir) {
            // this is for uploading folders with Drag&Drop
            // param "dir" contains the relative path of the file
            if (strpos($dir, '..') !== false) {
                throw new \Exception('not allowed');
            }
            $dir =  '/' . trim($dir, '/ ');
        }

        $assetPath = $parentAsset->getRealFullPath() . $dir . '/' . RequestParams::get($request, 'filename');

        return new JsonResponse([
            'exists' => Asset\Service::pathExists($assetPath),
        ]);
    }

    /**
     * @return array{success: bool, asset: ?Asset}
     *
     * @throws \Exception
     */
    protected function addAsset(Request $request, Config $config): array
    {
        $defaultUploadPath = $config['assets']['default_upload_path'] ?? '/';

        if (array_key_exists('Filedata', $_FILES)) {
            $filename = $_FILES['Filedata']['name'];
            $sourcePath = $_FILES['Filedata']['tmp_name'];
        } elseif (RequestParams::get($request, 'type') == 'base64') {
            $filename = RequestParams::get($request, 'filename');
            $sourcePath = CATLYN_SYSTEM_TEMP_DIRECTORY . '/upload-base64' . uniqid() . '.tmp';
            $data = preg_replace('@^data:[^,]+;base64,@', '', RequestParams::get($request, 'data'));
            $filesystem = new Filesystem();
            $filesystem->dumpFile($sourcePath, base64_decode($data));
        } else {
            throw new \Exception('The filename of the asset is empty');
        }

        $parentId = $request->query->getInt('parentId');
        $parentPath = $request->query->get('parentPath');

        if (RequestParams::get($request, 'dir') && RequestParams::get($request, 'parentId')) {
            // this is for uploading folders with Drag&Drop
            // param "dir" contains the relative path of the file
            $parent = Asset::getById((int) RequestParams::get($request, 'parentId'));
            $dir = RequestParams::get($request, 'dir');
            if (strpos($dir, '..') !== false) {
                throw new \Exception('not allowed');
            }

            $newPath = $parent->getRealFullPath() . '/' . trim($dir, '/ ');

            $maxRetries = 5;
            $newParent = null;
            for ($retries = 0; $retries < $maxRetries; $retries++) {
                try {
                    $newParent = Asset\Service::createFolderByPath($newPath);

                    break;
                } catch (\Exception $e) {
                    if ($retries < ($maxRetries - 1)) {
                        $waitTime = rand(100000, 900000); // microseconds
                        usleep($waitTime); // wait specified time until we restart the transaction
                    } else {
                        // if the transaction still fail after $maxRetries retries, we throw out the exception
                        throw $e;
                    }
                }
            }
            if ($newParent) {
                $parentId = $newParent->getId();
            }
        } elseif (!RequestParams::get($request, 'parentId') && $parentPath) {
            $parent = Asset::getByPath($parentPath);
            if ($parent instanceof Asset\Folder) {
                $parentId = $parent->getId();
            } else { //create defined parent folder, if doesn't exist.
                $parentId = Asset\Service::createFolderByPath($parentPath)->getId();
            }
        }

        $filename = Element\Service::getValidKey($filename, 'asset');
        if (empty($filename)) {
            throw new \Exception('The filename of the asset is empty');
        }

        $context = RequestParams::get($request, 'context');
        if ($context) {
            $context = json_decode($context, true);
            $context = $context ?: [];

            $this->validateManyToManyRelationAssetType($context, $filename, $sourcePath);

            $event = new ResolveUploadTargetEvent($parentId, $filename);
            $event->setArgument('context', $context);

            \Catlyn::getEventDispatcher()->dispatch($event, AssetEvents::RESOLVE_UPLOAD_TARGET);
            $filename = Element\Service::getValidKey($event->getFilename(), 'asset');
            $parentId = $event->getParentId();
        }

        if (!$parentId) {
            $parentId = Asset\Service::createFolderByPath($defaultUploadPath)->getId();
        }

        $parentAsset = Asset::getById((int)$parentId);

        if (!RequestParams::get($request, 'allowOverwrite')) {
            // check for duplicate filename
            $filename = $this->getSafeFilename($parentAsset->getRealFullPath(), $filename);
        }

        if (!$parentAsset->isAllowed('create')) {
            throw $this->createAccessDeniedHttpException(
                'Missing the permission to create new assets in the folder: ' . $parentAsset->getRealFullPath()
            );
        }

        if (is_file($sourcePath) && filesize($sourcePath) < 1) {
            throw new \Exception('File is empty!');
        } elseif (!is_file($sourcePath)) {
            throw new \Exception('Something went wrong, please check upload_max_filesize and post_max_size in your php.ini as well as the write permissions of your temporary directories.');
        }

        // check if there is a requested type and if matches the asset type of the uploaded file
        $uploadAssetType = RequestParams::get($request, 'uploadAssetType');
        if ($uploadAssetType) {
            $mimetype = MimeTypes::getDefault()->guessMimeType($sourcePath);
            $assetType = Asset::getTypeFromMimeMapping($mimetype, $filename);

            if ($uploadAssetType !== $assetType) {
                throw new \Exception("Mime type $mimetype does not match with asset type: $uploadAssetType");
            }
        }

        if (RequestParams::get($request, 'allowOverwrite') && Asset\Service::pathExists($parentAsset->getRealFullPath().'/'.$filename)) {
            $asset = Asset::getByPath($parentAsset->getRealFullPath().'/'.$filename);
            $asset->setStream(fopen($sourcePath, 'rb', false, File::getContext()));
            $asset->save();
        } else {
            $asset = Asset::create($parentId, [
                'filename' => $filename,
                'sourcePath' => $sourcePath,
                'userOwner' => $this->getAdminUser()->getId(),
                'userModification' => $this->getAdminUser()->getId(),
            ]);
        }

        @unlink($sourcePath);

        return [
            'success' => true,
            'asset' => $asset,
        ];
    }

    protected function getSafeFilename(string $targetPath, string $filename): string
    {
        $pathinfo = pathinfo($filename);
        $originalFilename = $pathinfo['filename'];
        $originalFileextension = empty($pathinfo['extension']) ? '' : '.' . $pathinfo['extension'];
        $count = 1;

        if ($targetPath == '/') {
            $targetPath = '';
        }

        while (true) {
            if (Asset\Service::pathExists($targetPath . '/' . $filename)) {
                $filename = $originalFilename . '_' . $count . $originalFileextension;
                $count++;
            } else {
                return $filename;
            }
        }
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/replace-asset', name: 'catlyn_admin_asset_replaceasset', methods: ['POST', 'PUT'])]
    public function replaceAssetAction(Request $request, TranslatorInterface $translator): JsonResponse
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        $newFilename = Element\Service::getValidKey($_FILES['Filedata']['name'], 'asset');
        $mimetype = MimeTypes::getDefault()->guessMimeType($_FILES['Filedata']['tmp_name']);
        $newType = Asset::getTypeFromMimeMapping($mimetype, $newFilename);

        if ($newType != $asset->getType()) {
            return $this->adminJson([
                'success' => false,
                'message' => sprintf($translator->trans('asset_type_change_not_allowed', [], 'admin'), $newType, $asset->getType()),
            ]);
        }

        $stream = fopen($_FILES['Filedata']['tmp_name'], 'r+');
        $asset->setStream($stream);
        $asset->setCustomSetting('thumbnails', null);
        if (method_exists($asset, 'getEmbeddedMetaData')) {
            $asset->getEmbeddedMetaData(true);
        }
        $asset->setUserModification($this->getAdminUser()->getId());

        $newFileExt = pathinfo($newFilename, PATHINFO_EXTENSION);
        $currentFileExt = pathinfo($asset->getFilename(), PATHINFO_EXTENSION);
        if ($newFileExt != $currentFileExt) {
            $newFilename = preg_replace('/\.' . $currentFileExt . '$/i', '.' . $newFileExt, $asset->getFilename());
            $newFilename = Element\Service::getSafeCopyName($newFilename, $asset->getParent());
            $asset->setFilename($newFilename);
        }

        if ($asset->isAllowed('publish')) {
            $asset->save();

            $response = $this->adminJson([
                'id' => $asset->getId(),
                'path' => $asset->getRealFullPath(),
                'success' => true,
            ]);

            // set content-type to text/html, otherwise (when application/json is sent) chrome will complain in
            // Ext.form.Action.Submit and mark the submission as failed
            $response->headers->set('Content-Type', 'text/html');

            return $response;
        } else {
            throw new \Exception('missing permission');
        }
    }

    #[Route(path: '/add-folder', name: 'catlyn_admin_asset_addfolder', methods: ['POST'])]
    public function addFolderAction(Request $request): JsonResponse
    {
        $success = false;
        $parentAsset = Asset::getById((int)RequestParams::get($request, 'parentId'));
        $equalAsset = Asset::getByPath($parentAsset->getRealFullPath() . '/' . RequestParams::get($request, 'name'));

        if ($parentAsset->isAllowed('create')) {
            if (!$equalAsset) {
                $asset = Asset::create(RequestParams::get($request, 'parentId'), [
                    'filename' => RequestParams::get($request, 'name'),
                    'type' => 'folder',
                    'userOwner' => $this->getAdminUser()->getId(),
                    'userModification' => $this->getAdminUser()->getId(),
                ]);
                $success = true;
            }
        } else {
            Logger::debug('prevented creating asset because of missing permissions');
        }

        return $this->adminJson(['success' => $success]);
    }

    #[Route(path: '/delete', name: 'catlyn_admin_asset_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request): JsonResponse
    {
        $type = RequestParams::get($request, 'type');

        if ($type === 'children') {
            $parentAsset = Asset::getById((int) RequestParams::get($request, 'id'));

            $list = new Asset\Listing();
            $list->setCondition('`path` LIKE ?', [Helper::escapeLike($parentAsset->getRealFullPath()) . '/%']);
            $list->setLimit((int)RequestParams::get($request, 'amount'));
            $list->setOrderKey('LENGTH(`path`)', false);
            $list->setOrder('DESC');

            $deletedItems = [];
            foreach ($list as $asset) {
                $deletedItems[$asset->getId()] = $asset->getRealFullPath();
                if ($asset->isAllowed('delete') && !$asset->isLocked()) {
                    $asset->delete();
                }
            }

            return $this->adminJson(['success' => true, 'deleted' => $deletedItems]);
        }
        if (RequestParams::get($request, 'id')) {
            $asset = Asset::getById((int) RequestParams::get($request, 'id'));
            if ($asset && $asset->isAllowed('delete')) {
                if ($asset->isLocked()) {
                    return $this->adminJson([
                        'success' => false,
                        'message' => 'prevented deleting asset, because it is locked: ID: ' . $asset->getId(),
                    ]);
                }

                $asset->delete();

                return $this->adminJson(['success' => true]);
            }
        }

        throw $this->createAccessDeniedHttpException();
    }

    /**
     * @throws \Exception
     */
    protected function getTreeNodeConfig(ElementInterface $element): array
    {
        return $this->elementService->getElementTreeNodeConfig($element);
    }

    /**
     *
     * @throws \Exception
     * @throws RuntimeException
     */
    #[Route(path: '/update', name: 'catlyn_admin_asset_update', methods: ['PUT'])]
    public function updateAction(Request $request): JsonResponse
    {
        $data = ['success' => false];
        $allowUpdate = true;

        $updateData = array_merge($request->request->all(), $request->query->all());

        $asset = Asset::getById((int) RequestParams::get($request, 'id'));
        if ($asset->isAllowed('settings')) {
            $asset->setUserModification($this->getAdminUser()->getId());

            // if the position is changed the path must be changed || also from the children
            if ($parentId = RequestParams::get($request, 'parentId')) {
                $parentAsset = Asset::getById((int) $parentId);

                //check if parent is changed i.e. asset is moved
                if ($asset->getParentId() != $parentAsset->getId()) {
                    if (!$parentAsset->isAllowed('create')) {
                        throw new RuntimeException('Prevented moving asset - no create permission on new parent.');
                    }

                    $intendedPath = $parentAsset->getRealPath();
                    $pKey = $parentAsset->getKey();
                    if (!empty($pKey)) {
                        $intendedPath .= $parentAsset->getKey() . '/';
                    }

                    $assetWithSamePath = Asset::getByPath($intendedPath . $asset->getKey());

                    if ($assetWithSamePath != null) {
                        $allowUpdate = false;
                    }

                    if ($asset->isLocked()) {
                        $allowUpdate = false;
                    }
                }
            }

            if ($allowUpdate) {
                if (RequestParams::get($request, 'filename') != $asset->getFilename() && !$asset->isAllowed('rename')) {
                    unset($updateData['filename']);
                    Logger::debug('prevented renaming asset because of missing permissions.');
                }

                $asset->setValues($updateData);

                try {
                    $asset->save();
                    $data = [
                        'success' => true,
                        'treeData' => $this->getTreeNodeConfig($asset),
                    ];
                } catch (\Exception $e) {
                    return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
                }
            } else {
                $msg = 'prevented moving asset, asset with same path+key already exists';
                $msg .= ' at target location or the asset is locked. ID: ' . $asset->getId();
                Logger::debug($msg);

                return $this->adminJson(['success' => false, 'message' => $msg]);
            }
        } elseif ($asset->isAllowed('rename') && RequestParams::get($request, 'filename')) {
            //just rename
            try {
                $asset->setFilename(RequestParams::get($request, 'filename'));
                $asset->save();
                $data = [
                    'success' => true,
                    'treeData' => $this->getTreeNodeConfig($asset),
                ];
            } catch (\Exception $e) {
                return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
            }
        } else {
            Logger::debug('prevented update asset because of missing permissions ');
        }

        return $this->adminJson($data);
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/save', name: 'catlyn_admin_asset_save', methods: ['PUT', 'POST'])]
    public function saveAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }

        if ($asset->isAllowed('publish')) {
            // metadata
            if (RequestParams::get($request, 'metadata')) {
                $metadata = $this->decodeJson(RequestParams::get($request, 'metadata'));

                $metadataEvent = new GenericEvent($this, [
                    'id' => $asset->getId(),
                    'metadata' => $metadata,
                ]);
                $eventDispatcher->dispatch($metadataEvent, AdminEvents::ASSET_METADATA_PRE_SET);

                $metadata = $metadataEvent->getArgument('metadata');
                $metadataValues = $metadata['values'];

                $metadataValues = Asset\Service::minimizeMetadata($metadataValues, 'editor');
                $asset->setMetadataRaw($metadataValues);
            }

            // properties
            if (RequestParams::get($request, 'properties')) {
                $properties = [];
                $propertiesData = $this->decodeJson(RequestParams::get($request, 'properties'));

                if (is_array($propertiesData)) {
                    foreach ($propertiesData as $propertyName => $propertyData) {
                        $value = $propertyData['data'];

                        try {
                            $property = new Model\Property();
                            $property->setType($propertyData['type']);
                            $property->setName($propertyName);
                            $property->setCtype('asset');
                            $property->setDataFromEditmode($value);
                            $property->setInheritable($propertyData['inheritable']);

                            $properties[$propertyName] = $property;
                        } catch (\Exception $e) {
                            Logger::err("Can't add " . $propertyName . ' to asset ' . $asset->getRealFullPath());
                        }
                    }

                    $asset->setProperties($properties);
                }
            }

            $this->applySchedulerDataToElement($request, $asset);

            if (RequestParams::get($request, 'data')) {
                $asset->setData(RequestParams::get($request, 'data'));
            }

            // image specific data
            if ($asset instanceof Asset\Image) {
                if (RequestParams::get($request, 'image')) {
                    $imageData = $this->decodeJson(RequestParams::get($request, 'image'));
                    if (isset($imageData['focalPoint'])) {
                        $asset->setCustomSetting('focalPointX', $imageData['focalPoint']['x']);
                        $asset->setCustomSetting('focalPointY', $imageData['focalPoint']['y']);
                    }
                } else {
                    // wipe all data
                    $asset->removeCustomSetting('focalPointX');
                    $asset->removeCustomSetting('focalPointY');
                }
            }

            $asset->setUserModification($this->getAdminUser()->getId());
            if (RequestParams::get($request, 'task') === 'session') {
                // save to session only
                Asset\Service::saveElementToSession($asset, $request->getSession()->getId());
            } else {
                $asset->save();
            }

            $treeData = $this->getTreeNodeConfig($asset);

            return $this->adminJson([
                'success' => true,
                'data' => [
                    'versionDate' => $asset->getModificationDate(),
                    'versionCount' => $asset->getVersionCount(),
                ],
                'treeData' => $treeData,
            ]);
        } else {
            throw $this->createAccessDeniedHttpException();
        }
    }

    #[Route(path: '/publish-version', name: 'catlyn_admin_asset_publishversion', methods: ['POST'])]
    public function publishVersionAction(Request $request): JsonResponse
    {
        $id = (int)RequestParams::get($request, 'id');
        $version = Model\Version::getById($id);
        $asset = $version?->loadData();

        if (!$asset) {
            throw $this->createNotFoundException('Version with id [' . $id . "] doesn't exist");
        }

        $currentAsset = Asset::getById($asset->getId());
        if ($currentAsset->isAllowed('publish')) {
            try {
                $asset->setUserModification($this->getAdminUser()->getId());
                $asset->save();

                $treeData = $this->getTreeNodeConfig($asset);

                return $this->adminJson(['success' => true, 'treeData' => $treeData]);
            } catch (\Exception $e) {
                return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        throw $this->createAccessDeniedHttpException();
    }

    #[Route(path: '/show-version', name: 'catlyn_admin_asset_showversion', methods: ['GET'])]
    public function showVersionAction(Request $request, Environment $twig): Response
    {
        $id = (int)RequestParams::get($request, 'id');
        $version = Model\Version::getById($id);
        $asset = $version?->loadData();
        if (!$asset) {
            throw $this->createNotFoundException('Version with id [' . $id . "] doesn't exist");
        }

        if (!$asset->isAllowed('versions')) {
            throw $this->createAccessDeniedHttpException('Permission denied, version id [' . $id . ']');
        }

        if ($asset instanceof Asset\Document && $asset->getMimeType() === self::PDF_MIMETYPE) {
            $previewData = ['thumbnailPath' => ''];
            $previewData['assetPath'] = $asset->getRealFullPath();

            return $this->render(
                '@CatlynAdmin/admin/asset/get_preview_pdf_open_in_new_tab.html.twig',
                $previewData
            );
        }

        Tool\UserTimezone::setUserTimezone($request->query->get('userTimezone'));

        if ($timezone = Tool\UserTimezone::getUserTimezone()) {
            $twig->getExtension(CoreExtension::class)->setTimezone($timezone);
        }

        $loader = \Catlyn::getContainer()->get('catlyn.implementation_loader.asset.metadata.data');

        return $this->render(
            '@CatlynAdmin/admin/asset/show_version_' . strtolower($asset->getType()) . '.html.twig',
            [
                'asset' => $asset,
                'version' => $version,
                'loader' => $loader,
            ]
        );
    }

    #[Route(path: '/download', name: 'catlyn_admin_asset_download', methods: ['GET'])]
    public function downloadAction(Request $request): StreamedResponse
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }

        if (!$asset->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view asset');
        }

        $stream = $asset->getStream();

        if (!is_resource($stream)) {
            throw $this->createNotFoundException('Unable to get resource for asset ' . $asset->getId());
        }

        return new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
        }, 200, [
            'Content-Type' => $asset->getMimeType(),
            'Content-Disposition' => sprintf('attachment; filename="%s"', $asset->getFilename()),
            'Content-Length' => $asset->getFileSize(),
        ]);
    }

    #[Route(path: '/download-image-thumbnail', name: 'catlyn_admin_asset_downloadimagethumbnail', methods: ['GET'])]
    public function downloadImageThumbnailAction(Request $request): BinaryFileResponse
    {
        $image = Asset\Image::getById((int) RequestParams::get($request, 'id'));

        if (!$image) {
            throw $this->createNotFoundException('Asset not found');
        }

        if (!$image->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view thumbnail');
        }

        $config = null;
        $thumbnail = null;
        $thumbnailName = RequestParams::get($request, 'thumbnail');
        $thumbnailFile = null;
        $deleteThumbnail = true;

        if (RequestParams::get($request, 'config')) {
            $config = $this->decodeJson(RequestParams::get($request, 'config'));
        } elseif (RequestParams::get($request, 'type')) {
            $predefined = [
                'web' => [
                    'resize_mode' => 'scaleByWidth',
                    'width' => 3500,
                    'dpi' => 72,
                    'format' => 'JPEG',
                    'quality' => 85,
                ],
                'print' => [
                    'resize_mode' => 'scaleByWidth',
                    'width' => 6000,
                    'dpi' => 300,
                    'format' => 'JPEG',
                    'quality' => 95,
                ],
                'office' => [
                    'resize_mode' => 'scaleByWidth',
                    'width' => 1190,
                    'dpi' => 144,
                    'format' => 'JPEG',
                    'quality' => 90,
                ],
            ];

            $config = $predefined[RequestParams::get($request, 'type')];
        } elseif ($thumbnailName) {
            $thumbnail = $image->getThumbnail($thumbnailName);
            $deleteThumbnail = false;
        }

        if ($config) {
            $thumbnailConfig = new Asset\Image\Thumbnail\Config();
            $thumbnailConfig->setName('catlyn-download-' . $image->getId() . '-' . md5(RequestParams::get($request, 'config')));

            if ($config['resize_mode'] == 'scaleByWidth') {
                $thumbnailConfig->addItem('scaleByWidth', [
                    'width' => $config['width'],
                ]);
            } elseif ($config['resize_mode'] == 'scaleByHeight') {
                $thumbnailConfig->addItem('scaleByHeight', [
                    'height' => $config['height'],
                ]);
            } else {
                $thumbnailConfig->addItem('resize', [
                    'width' => $config['width'],
                    'height' => $config['height'],
                ]);
            }

            if (!empty($config['quality']) && $config['quality'] <= 100 && $config['quality'] > 0) {
                $thumbnailConfig->setQuality($config['quality']);
            }

            if (!empty($config['format'])) {
                $thumbnailConfig->setFormat($config['format']);
            }

            $thumbnailConfig->setRasterizeSVG(true);

            if ($thumbnailConfig->getFormat() == 'JPEG') {
                $thumbnailConfig->setPreserveMetaData(true);

                if (empty($config['quality'])) {
                    $thumbnailConfig->setPreserveColor(true);
                }
            }

            $thumbnail = $image->getThumbnail($thumbnailConfig);
            $thumbnailFile = $thumbnail->getLocalFile();

            $exiftool = \Catlyn\Tool\Console::getExecutable('exiftool');
            if ($thumbnailConfig->getFormat() == 'JPEG' && $exiftool && isset($config['dpi']) && $config['dpi']) {
                $process = new Process([$exiftool, '-overwrite_original', '-xresolution=' . (int)$config['dpi'], '-yresolution=' . (int)$config['dpi'], '-resolutionunit=inches', $thumbnailFile]);
                $process->run();
            }
        }

        if ($thumbnail) {
            $thumbnailConfig = $thumbnail->getConfig();
            if ($thumbnailConfig->getFormat() === 'SOURCE' &&
                $autoFormatConfigs = $thumbnailConfig->getAutoFormatThumbnailConfigs()) {
                $autoFormatConfig = current($autoFormatConfigs);
                $thumbnail = $image->getThumbnail($autoFormatConfig);
            }

            $thumbnailFile = $thumbnailFile ?: $thumbnail->getLocalFile();

            $downloadFilename = preg_replace(
                '/\.' . preg_quote(pathinfo($image->getFilename(), PATHINFO_EXTENSION)) . '$/i',
                '.' . $thumbnail->getFileExtension(),
                $image->getFilename()
            );

            clearstatcache();

            $response = new BinaryFileResponse($thumbnailFile);
            $response->headers->set('Content-Type', $thumbnail->getMimeType());
            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $downloadFilename);
            $this->addThumbnailCacheHeaders($response);
            $response->deleteFileAfterSend($deleteThumbnail);

            return $response;
        }

        throw $this->createNotFoundException('Thumbnail not found');
    }

    #[Route(path: '/get-asset', name: 'catlyn_admin_asset_getasset', methods: ['GET'])]
    public function getAssetAction(Request $request): StreamedResponse
    {
        $image = Asset::getById((int)RequestParams::get($request, 'id'));

        if (!$image) {
            throw $this->createNotFoundException('Asset not found');
        }

        if (!$image->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view asset');
        }

        $stream = $image->getStream();

        if (!is_resource($stream)) {
            throw $this->createNotFoundException('Unable to get resource for asset ' . $image->getId());
        }

        $response = new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
        }, 200, [
            'Content-Type' => $image->getMimeType(),
            'Access-Control-Allow-Origin' => '*',
        ]);
        $this->addThumbnailCacheHeaders($response);

        return $response;
    }

    #[Route(path: '/get-image-thumbnail', name: 'catlyn_admin_asset_getimagethumbnail', methods: ['GET'])]
    public function getImageThumbnailAction(Request $request): BinaryFileResponse|JsonResponse|StreamedResponse
    {
        $fileinfo = RequestParams::get($request, 'fileinfo');
        $image = Asset\Image::getById((int)RequestParams::get($request, 'id'));

        if (!$image) {
            throw $this->createNotFoundException('Asset not found');
        }

        if (!$image->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view thumbnail');
        }

        $thumbnailConfig = null;

        if (RequestParams::get($request, 'thumbnail')) {
            $thumbnailConfig = $image->getThumbnail(RequestParams::get($request, 'thumbnail'))->getConfig();
        }
        if (!$thumbnailConfig) {
            if (RequestParams::get($request, 'config')) {
                $thumbnailConfig = $image->getThumbnail($this->decodeJson(RequestParams::get($request, 'config')))->getConfig();
            } else {
                $thumbnailConfig = $image->getThumbnail(array_merge($request->request->all(), $request->query->all()))->getConfig();
            }
        } else {
            // no high-res images in admin mode (editmode)
            // this is mostly because of the document's image editable, which doesn't know anything about the thumbnail
            // configuration, so the dimensions would be incorrect (double the size)
            $thumbnailConfig->setHighResolution(1);
        }

        $format = strtolower($thumbnailConfig->getFormat());
        if ($format == 'source' || $format == 'print') {
            $thumbnailConfig->setFormat('PNG');
            $thumbnailConfig->setRasterizeSVG(true);
        }

        if (RequestParams::get($request, 'treepreview')) {
            $thumbnailConfig = Asset\Image\Thumbnail\Config::getPreviewConfig();
            $exists = $image->getThumbnail($thumbnailConfig)->exists();
            if (!$exists) {
                if (RequestParams::get($request, 'origin') === 'treeNode') {
                    \Catlyn::getContainer()->get('messenger.bus.catlyn-core')->dispatch(
                        new AssetPreviewImageMessage($image->getId())
                    );

                    throw $this->createNotFoundException(sprintf('Tree preview thumbnail not available for asset %s', $image->getId()));
                } elseif (RequestParams::get($request, 'origin') === 'folderPreview') {
                    return new BinaryFileResponse(CATLYN_WEB_ROOT . '/bundles/catlynadmin/img/video-loading.gif');
                }
            }
        }

        $cropPercent = RequestParams::get($request, 'cropPercent');
        if ($cropPercent && filter_var($cropPercent, FILTER_VALIDATE_BOOLEAN)) {
            $thumbnailConfig->addItemAt(0, 'cropPercent', [
                'width' => RequestParams::get($request, 'cropWidth'),
                'height' => RequestParams::get($request, 'cropHeight'),
                'y' => RequestParams::get($request, 'cropTop'),
                'x' => RequestParams::get($request, 'cropLeft'),
            ]);

            $thumbnailConfig->generateAutoName();
        }

        $thumbnail = $image->getThumbnail($thumbnailConfig);

        if ($fileinfo) {
            return $this->adminJson([
                'width' => $thumbnail->getWidth(),
                'height' => $thumbnail->getHeight(), ]);
        }

        $stream = $thumbnail->getStream();

        if (!$stream) {
            return new BinaryFileResponse(CATLYN_WEB_ROOT . '/bundles/catlynadmin/img/filetype-not-supported.svg');
        }

        $response = new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
        }, 200, [
            'Content-Type' => $thumbnail->getMimeType(),
            'Access-Control-Allow-Origin' => '*',
        ]);

        $this->addThumbnailCacheHeaders($response);

        return $response;
    }

    #[Route(path: '/get-folder-thumbnail', name: 'catlyn_admin_asset_getfolderthumbnail', methods: ['GET'])]
    public function getFolderThumbnailAction(Request $request): StreamedResponse
    {
        $folder = null;

        if (RequestParams::get($request, 'id')) {
            $folder = Asset\Folder::getById((int)RequestParams::get($request, 'id'));
            if ($folder instanceof  Asset\Folder) {
                if (!$folder->isAllowed('view')) {
                    throw $this->createAccessDeniedException('not allowed to view thumbnail');
                }

                $stream = $folder->getPreviewImage();
                if (!$stream) {
                    throw $this->createNotFoundException(sprintf('Tree preview thumbnail not available for asset %s', $folder->getId()));
                } else {
                    $response = new StreamedResponse(function () use ($stream) {
                        fpassthru($stream);
                    }, 200, [
                        'Content-Type' => 'image/jpg',
                    ]);
                }

                $this->addThumbnailCacheHeaders($response);

                return $response;
            }
        }

        throw $this->createNotFoundException('could not load asset folder');
    }

    #[Route(path: '/get-video-thumbnail', name: 'catlyn_admin_asset_getvideothumbnail', methods: ['GET'])]
    public function getVideoThumbnailAction(Request $request): StreamedResponse
    {
        $video = null;

        if (RequestParams::get($request, 'id')) {
            $video = Asset\Video::getById((int)RequestParams::get($request, 'id'));
        } elseif (RequestParams::get($request, 'path')) {
            $video = Asset\Video::getByPath(RequestParams::get($request, 'path'));
        }

        if (!$video) {
            throw $this->createNotFoundException('could not load video asset');
        }

        if (!$video->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view thumbnail');
        }

        $thumbnail = array_merge($request->request->all(), $request->query->all());

        if (RequestParams::get($request, 'treepreview')) {
            $thumbnail = Asset\Image\Thumbnail\Config::getPreviewConfig();
        }

        $time = null;
        if (is_numeric(RequestParams::get($request, 'time'))) {
            $time = (int)RequestParams::get($request, 'time');
        }

        if (RequestParams::get($request, 'settime')) {
            $video->removeCustomSetting('image_thumbnail_asset');
            $video->setCustomSetting('image_thumbnail_time', $time);
            $video->save();
        }

        $image = null;
        if (RequestParams::get($request, 'image')) {
            $image = Asset\Image::getById((int)RequestParams::get($request, 'image'));
        }

        if (RequestParams::get($request, 'setimage') && $image) {
            $video->removeCustomSetting('image_thumbnail_time');
            $video->setCustomSetting('image_thumbnail_asset', $image->getId());
            $video->save();
        }

        $thumb = $video->getImageThumbnail($thumbnail, $time, $image);

        if (RequestParams::get($request, 'origin') === 'treeNode' && !$thumb->exists()) {
            \Catlyn::getContainer()->get('messenger.bus.catlyn-core')->dispatch(
                new AssetPreviewImageMessage($video->getId())
            );

            throw $this->createNotFoundException(sprintf('Tree preview thumbnail not available for asset %s', $video->getId()));
        }

        $stream = $thumb->getStream();
        if (!$stream) {
            throw $this->createNotFoundException('Unable to get video thumbnail for video ' . $video->getId());
        }

        $response = new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
        }, 200, [
            'Content-Type' => 'image/' . $thumb->getFileExtension(),
        ]);

        $this->addThumbnailCacheHeaders($response);

        return $response;
    }

    #[Route(path: '/get-document-thumbnail', name: 'catlyn_admin_asset_getdocumentthumbnail', methods: ['GET'])]
    public function getDocumentThumbnailAction(Request $request): BinaryFileResponse|StreamedResponse
    {
        $document = Asset\Document::getById((int)RequestParams::get($request, 'id'));

        if (!$document) {
            throw $this->createNotFoundException('could not load document asset');
        }

        if (!$document->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view thumbnail');
        }

        $thumbnail = Asset\Image\Thumbnail\Config::getByAutoDetect(array_merge($request->request->all(), $request->query->all()));

        $format = strtolower($thumbnail->getFormat());
        if ($format == 'source') {
            $thumbnail->setFormat('jpeg'); // default format for documents is JPEG not PNG (=too big)
        }

        if (RequestParams::get($request, 'treepreview')) {
            $thumbnail = Asset\Image\Thumbnail\Config::getPreviewConfig();
        }

        $page = 1;
        if (is_numeric(RequestParams::get($request, 'page'))) {
            $page = (int)RequestParams::get($request, 'page');
        }

        $thumb = $document->getImageThumbnail($thumbnail, $page);

        if (RequestParams::get($request, 'origin') === 'treeNode' && !$thumb->exists()) {
            \Catlyn::getContainer()->get('messenger.bus.catlyn-core')->dispatch(
                new AssetPreviewImageMessage($document->getId())
            );

            throw $this->createNotFoundException(sprintf('Tree preview thumbnail not available for asset %s', $document->getId()));
        }

        $stream = $thumb->getStream();
        if ($stream) {
            $response = new StreamedResponse(function () use ($stream) {
                fpassthru($stream);
            }, 200, [
                'Content-Type' => 'image/' . $thumb->getFileExtension(),
            ]);
        } else {
            $response = new BinaryFileResponse(CATLYN_WEB_ROOT . '/bundles/catlynadmin/img/filetype-not-supported.svg');
        }

        $this->addThumbnailCacheHeaders($response);

        return $response;
    }

    protected function addThumbnailCacheHeaders(Response $response): void
    {
        $lifetime = 300;
        $date = new \DateTime('now');
        $date->add(new \DateInterval('PT' . $lifetime . 'S'));

        $response->setMaxAge($lifetime);
        $response->setPublic();
        $response->setExpires($date);
        $response->headers->set('Pragma', '');
    }

    #[Route(path: '/get-preview-document', name: 'catlyn_admin_asset_getpreviewdocument', methods: ['GET'])]
    public function getPreviewDocumentAction(
        Request $request,
        TranslatorInterface $translator
    ): StreamedResponse|Response {
        $asset = Asset\Document::getById((int) RequestParams::get($request, 'id'));

        if (!$asset) {
            throw $this->createNotFoundException('could not load document asset');
        }

        if ($asset->isAllowed('view')) {
            if ($asset instanceof Asset\Document && $asset->getMimeType() === self::PDF_MIMETYPE) {
                $scanResponse = $this->getResponseByScanStatus($asset);
                $openPdfConfig = Config::getSystemConfiguration('assets')['document']['open_pdf_in_new_tab'];

                if ($openPdfConfig === 'all-pdfs' ||
                ($openPdfConfig === 'only-unsafe' && $scanResponse === PdfScanStatus::UNSAFE)) {
                    $thumbnail = $asset->getImageThumbnail(Asset\Image\Thumbnail\Config::getPreviewConfig());
                    $previewData = ['thumbnailPath' => $thumbnail->getPath()];
                    $previewData['assetPath'] = $asset->getRealFullPath();

                    return $this->render(
                        '@CatlynAdmin/admin/asset/get_preview_pdf_open_in_new_tab.html.twig',
                        $previewData
                    );
                }

                if ($scanResponse === PdfScanStatus::IN_PROGRESS) {
                    return $this->render('@CatlynAdmin/admin/asset/get_preview_pdf_in_progress.html.twig');
                } elseif ($scanResponse === PdfScanStatus::UNSAFE) {
                    return $this->render('@CatlynAdmin/admin/asset/get_preview_pdf_unsafe.html.twig');
                }
            }

            $stream = $this->getDocumentPreviewPdf($asset);
            if ($stream) {
                return new StreamedResponse(function () use ($stream) {
                    fpassthru($stream);
                }, 200, [
                    'Content-Type' => self::PDF_MIMETYPE,
                ]);
            } else {
                throw $this->createNotFoundException('Unable to get preview for asset ' . $asset->getId());
            }
        } else {
            throw $this->createAccessDeniedException('Access to asset ' . $asset->getId() . ' denied');
        }
    }

    private function getResponseByScanStatus(Asset\Document $asset, bool $processBackground = true): ?PdfScanStatus
    {
        if (!Config::getSystemConfiguration('assets')['document']['scan_pdf']) {
            return null;
        }

        $scanStatus = $asset->getScanStatus();
        if ($scanStatus === null) {
            $scanStatus = Asset\Enum\PdfScanStatus::IN_PROGRESS;
            if ($processBackground) {
                if (is_callable([$asset, 'addToUpdateTaskQueue'])) {
                    $asset->addToUpdateTaskQueue();
                } else {
                    // Todo: BC layer, remove with 3.0 release
                    \Catlyn::getContainer()->get('messenger.bus.catlyn-core')->dispatch(
                        new AssetUpdateTasksMessage($asset->getId())
                    );
                }
            }
        }

        return $scanStatus;
    }

    /**
     * @return resource|null
     */
    protected function getDocumentPreviewPdf(Asset\Document $asset)
    {
        $stream = null;

        if ($asset->getMimeType() == self::PDF_MIMETYPE) {
            $stream = $asset->getStream();
        }

        if (
            !$stream &&
            $asset->getPageCount() &&
            \Catlyn\Document::isAvailable() &&
            \Catlyn\Document::isFileTypeSupported($asset->getFilename())
        ) {
            try {
                $document = \Catlyn\Document::getInstance();
                $stream = $document->getPdf($asset);
            } catch (\Exception $e) {
                // nothing to do
            }
        }

        return $stream;
    }

    #[Route(path: '/get-preview-video', name: 'catlyn_admin_asset_getpreviewvideo', methods: ['GET'])]
    public function getPreviewVideoAction(Request $request): Response
    {
        $asset = Asset\Video::getById((int) RequestParams::get($request, 'id'));
        $configName = RequestParams::get($request, 'config');

        if (!$asset) {
            throw $this->createNotFoundException('could not load video asset');
        }

        if (!$asset->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to preview');
        }

        $previewData = ['asset' => $asset];

        $config = Asset\Video\Thumbnail\Config::getByName($configName);

        if (!$config instanceof Asset\Video\Thumbnail\Config) {
            $config = Asset\Video\Thumbnail\Config::getPreviewConfig();
        }

        $thumbnail = $asset->getThumbnail($config, ['mp4']);

        if ($thumbnail) {
            $previewData['asset'] = $asset;
            $previewData['thumbnail'] = $thumbnail;
            $previewData['config'] = $config->getName();

            if ($thumbnail['status'] == 'finished') {
                return $this->render(
                    '@CatlynAdmin/admin/asset/get_preview_video_display.html.twig',
                    $previewData
                );
            } else {
                return $this->render(
                    '@CatlynAdmin/admin/asset/get_preview_video_error.html.twig',
                    $previewData
                );
            }
        } else {
            return $this->render(
                '@CatlynAdmin/admin/asset/get_preview_video_error.html.twig',
                $previewData
            );
        }
    }

    #[Route(path: '/serve-video-preview', name: 'catlyn_admin_asset_servevideopreview', methods: ['GET'])]
    public function serveVideoPreviewAction(Request $request): StreamedResponse
    {
        $asset = Asset\Video::getById((int) RequestParams::get($request, 'id'));
        $configName = RequestParams::get($request, 'config');

        if (!$asset) {
            throw $this->createNotFoundException('could not load video asset');
        }

        if (!$asset->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to preview');
        }

        $config = Asset\Video\Thumbnail\Config::getByName($configName);

        if (!$config instanceof Asset\Video\Thumbnail\Config) {
            $config = Asset\Video\Thumbnail\Config::getPreviewConfig();
        }

        $thumbnail = $asset->getThumbnail($config, ['mp4']);
        $storagePath = $asset->getRealPath() . '/' . preg_replace('@^' . preg_quote($asset->getPath(), '@') . '@', '', urldecode($thumbnail['formats']['mp4']));

        $storage = Tool\Storage::get('thumbnail');
        if ($storage->fileExists($storagePath)) {
            $fs = $storage->fileSize($storagePath);
            $stream = $storage->readStream($storagePath);

            return new StreamedResponse(function () use ($stream) {
                fpassthru($stream);
            }, 200, [
                'Content-Type' => 'video/mp4',
                'Content-Length' => $fs,
                'Accept-Ranges' => 'bytes',
            ]);
        } else {
            throw $this->createNotFoundException('Video thumbnail not found');
        }
    }

    #[Route(path: '/image-editor', name: 'catlyn_admin_asset_imageeditor', methods: ['GET'])]
    public function imageEditorAction(Request $request): Response
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        if (!$asset->isAllowed('view')) {
            throw $this->createAccessDeniedException('Not allowed to preview');
        }

        return $this->render(
            '@CatlynAdmin/admin/asset/image_editor.html.twig',
            ['asset' => $asset]
        );
    }

    #[Route(path: '/image-editor-save', name: 'catlyn_admin_asset_imageeditorsave', methods: ['PUT'])]
    public function imageEditorSaveAction(Request $request): JsonResponse
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }

        if (!$asset->isAllowed('publish')) {
            throw $this->createAccessDeniedException('not allowed to publish');
        }

        $data = RequestParams::get($request, 'dataUri');
        $data = substr($data, strpos($data, ','));
        $data = base64_decode($data);
        $asset->setData($data);
        $asset->setUserModification($this->getAdminUser()->getId());
        $asset->save();

        return $this->adminJson(['success' => true]);
    }

    #[Route(path: '/get-folder-content-preview', name: 'catlyn_admin_asset_getfoldercontentpreview', methods: ['GET'])]
    public function getFolderContentPreviewAction(Request $request,
        EventDispatcherInterface $eventDispatcher,
        GridHelperService $gridHelperService): JsonResponse
    {
        $allParams = array_merge($request->request->all(), $request->query->all());

        $filterPrepareEvent = new GenericEvent($this, [
            'requestParams' => $allParams,
        ]);
        $eventDispatcher->dispatch($filterPrepareEvent, AdminEvents::ASSET_LIST_BEFORE_FILTER_PREPARE);

        $allParams = $filterPrepareEvent->getArgument('requestParams');

        $folder = Asset::getById((int) $allParams['id']);

        $start = 0;
        $limit = 10;

        if ($allParams['limit']) {
            $limit = $allParams['limit'];
        }
        if ($allParams['start']) {
            $start = $allParams['start'];
        }

        $conditionFilters = [];
        $list = new Asset\Listing();
        $conditionFilters[] = '`path` LIKE ' . ($folder->getRealFullPath() == '/' ? "'/%'" : $list->quote(Helper::escapeLike($folder->getRealFullPath()) . '/%')) . " AND `type` != 'folder'";

        $adminUser = $this->getAdminUser();

        if (!$adminUser->isAdmin()) {
            $conditionFilters[] = $gridHelperService->getPermittedPathsByUser('asset', $adminUser);
        }

        $condition = implode(' AND ', $conditionFilters);

        $list->setCondition($condition);
        $list->setLimit($limit);
        $list->setOffset($start);
        $list->setOrderKey('CAST(filename AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci ASC', false);

        $beforeListLoadEvent = new GenericEvent($this, [
            'list' => $list,
            'context' => $allParams,
        ]);
        $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::ASSET_LIST_BEFORE_LIST_LOAD);
        /** @var Asset\Listing $list */
        $list = $beforeListLoadEvent->getArgument('list');

        $list->load();

        $assets = [];

        foreach ($list as $asset) {
            $filenameDisplay = $asset->getFilename();
            if (strlen($filenameDisplay) > 32) {
                $filenameDisplay = substr($filenameDisplay, 0, 25) . '...' . pathinfo($filenameDisplay, PATHINFO_EXTENSION);
            }

            // Like for treeGetChildrenByIdAction, so we respect isAllowed method which can be extended (object DI) for custom permissions, so relying only users_workspaces_asset is insufficient and could lead security breach
            if ($asset->isAllowed('list')) {
                $assets[] = [
                    'id' => $asset->getId(),
                    'type' => $asset->getType(),
                    'filename' => $asset->getFilename(),
                    'filenameDisplay' => htmlspecialchars($filenameDisplay ?? ''),
                    'url' => $this->elementService->getThumbnailUrl($asset, ['origin' => 'folderPreview']),
                    'idPath' => $data['idPath'] = Element\Service::getIdPath($asset),
                ];
            }
        }

        // We need to temporary use data key to be compatible with the ASSET_LIST_AFTER_LIST_LOAD global event
        $result = ['data' => $assets, 'success' => true, 'total' => $list->getTotalCount()];

        $afterListLoadEvent = new GenericEvent($this, [
            'list' => $result,
            'context' => $allParams,
        ]);
        $eventDispatcher->dispatch($afterListLoadEvent, AdminEvents::ASSET_LIST_AFTER_LIST_LOAD);
        $result = $afterListLoadEvent->getArgument('list');

        // Here we revert to assets key
        return $this->adminJson(['assets' => $result['data'], 'success' => $result['success'], 'total' => $result['total']]);
    }

    #[Route(path: '/copy-info', name: 'catlyn_admin_asset_copyinfo', methods: ['GET'])]
    public function copyInfoAction(Request $request): JsonResponse
    {
        $transactionId = time();
        $pasteJobs = [];

        Tool\Session::useBag($request->getSession(), function (AttributeBagInterface $session) use ($transactionId) {
            $session->set((string) $transactionId, []);
        }, 'catlyn_copy');

        if (RequestParams::get($request, 'type') == 'recursive') {
            $asset = Asset::getById((int) RequestParams::get($request, 'sourceId'));

            if (!$asset) {
                throw $this->createNotFoundException('Source not found');
            }

            // first of all the new parent
            $pasteJobs[] = [[
                'url' => $this->generateUrl('catlyn_admin_asset_copy'),
                'method' => 'POST',
                'params' => [
                    'sourceId' => RequestParams::get($request, 'sourceId'),
                    'targetId' => RequestParams::get($request, 'targetId'),
                    'type' => 'child',
                    'transactionId' => $transactionId,
                    'saveParentId' => true,
                ],
            ]];

            if ($asset->hasChildren()) {
                // get amount of children
                $list = new Asset\Listing();
                $list->setCondition('`path` LIKE ?', [$list->escapeLike($asset->getRealFullPath()) . '/%']);
                $list->setOrderKey('LENGTH(`path`)', false);
                $list->setOrder('ASC');
                $childIds = $list->loadIdList();

                if (count($childIds) > 0) {
                    foreach ($childIds as $id) {
                        $pasteJobs[] = [[
                            'url' => $this->generateUrl('catlyn_admin_asset_copy'),
                            'method' => 'POST',
                            'params' => [
                                'sourceId' => $id,
                                'targetParentId' => RequestParams::get($request, 'targetId'),
                                'sourceParentId' => RequestParams::get($request, 'sourceId'),
                                'type' => 'child',
                                'transactionId' => $transactionId,
                            ],
                        ]];
                    }
                }
            }
        } elseif (RequestParams::get($request, 'type') == 'child' || RequestParams::get($request, 'type') == 'replace') {
            // the object itself is the last one
            $pasteJobs[] = [[
                'url' => $this->generateUrl('catlyn_admin_asset_copy'),
                'method' => 'POST',
                'params' => [
                    'sourceId' => RequestParams::get($request, 'sourceId'),
                    'targetId' => RequestParams::get($request, 'targetId'),
                    'type' => RequestParams::get($request, 'type'),
                    'transactionId' => $transactionId,
                ],
            ]];
        }

        return $this->adminJson([
            'pastejobs' => $pasteJobs,
        ]);
    }

    #[Route(path: '/copy', name: 'catlyn_admin_asset_copy', methods: ['POST'])]
    public function copyAction(Request $request): JsonResponse
    {
        $success = false;
        $sourceId = (int)RequestParams::get($request, 'sourceId');
        $source = Asset::getById($sourceId);

        $session = Tool\Session::getSessionBag($request->getSession(), 'catlyn_copy');
        $sessionBag = $session->get(RequestParams::get($request, 'transactionId'));

        $targetId = (int)RequestParams::get($request, 'targetId');
        if (RequestParams::get($request, 'targetParentId')) {
            $sourceParent = Asset::getById((int) RequestParams::get($request, 'sourceParentId'));

            // this is because the key can get the prefix "_copy" if the target does already exists
            if ($sessionBag['parentId']) {
                $targetParent = Asset::getById($sessionBag['parentId']);
            } else {
                $targetParent = Asset::getById((int) RequestParams::get($request, 'targetParentId'));
            }

            $targetPath = preg_replace('@^' . $sourceParent->getRealFullPath() . '@', $targetParent . '/', $source->getRealPath());
            $target = Asset::getByPath($targetPath);
        } else {
            $target = Asset::getById($targetId);
        }

        if (!$target) {
            throw $this->createNotFoundException('Target not found');
        }

        if ($target->isAllowed('create')) {
            $source = Asset::getById($sourceId);
            if ($source != null) {
                if (RequestParams::get($request, 'type') == 'child') {
                    $newAsset = $this->_assetService->copyAsChild($target, $source);

                    // this is because the key can get the prefix "_copy" if the target does already exists
                    if (RequestParams::get($request, 'saveParentId')) {
                        $sessionBag['parentId'] = $newAsset->getId();
                    }
                } elseif (RequestParams::get($request, 'type') == 'replace') {
                    $this->_assetService->copyContents($target, $source);
                }

                $session->set(RequestParams::get($request, 'transactionId'), $sessionBag);

                $success = true;
            } else {
                Logger::debug('prevended copy/paste because asset with same path+key already exists in this location');
            }
        } else {
            Logger::error('could not execute copy/paste because of missing permissions on target [ ' . $targetId . ' ]');

            throw $this->createAccessDeniedHttpException();
        }

        return $this->adminJson(['success' => $success]);
    }

    #[Route(path: '/download-as-zip-jobs', name: 'catlyn_admin_asset_downloadaszipjobs', methods: ['GET'])]
    public function downloadAsZipJobsAction(Request $request): JsonResponse
    {
        $jobId = uniqid();
        $filesPerJob = 5;
        $jobs = [];
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }

        if ($asset->isAllowed('view')) {
            $parentPath = $asset->getRealFullPath();
            if ($asset->getId() == 1) {
                $parentPath = '';
            }

            $db = \Catlyn\Db::get();
            $conditionFilters = [];
            $selectedIds = explode(',', RequestParams::get($request, 'selectedIds', ''));
            $quotedSelectedIds = [];
            foreach ($selectedIds as $selectedId) {
                if ($selectedId) {
                    $quotedSelectedIds[] = $db->quote($selectedId);
                }
            }
            if (!empty($quotedSelectedIds)) {
                //add a condition if id numbers are specified
                $conditionFilters[] = 'id IN (' . implode(',', $quotedSelectedIds) . ')';
            }
            $conditionFilters[] = '`path` LIKE ' . $db->quote(Helper::escapeLike($parentPath) . '/%') . ' AND `type` != ' . $db->quote('folder');
            if (!$this->getAdminUser()->isAdmin()) {
                $userIds = $this->getAdminUser()->getRoles();
                $userIds[] = $this->getAdminUser()->getId();
                $conditionFilters[] = ' (
                   (select list from users_workspaces_asset where userId in (' . implode(',', $userIds) . ') and LOCATE(CONCAT(`path`, filename),cpath)=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                   OR
                   (select list from users_workspaces_asset where userId in (' . implode(',', $userIds) . ') and LOCATE(cpath,CONCAT(`path`, filename))=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                )';
            }

            $condition = implode(' AND ', $conditionFilters);

            $assetList = new Asset\Listing();
            $assetList->setCondition($condition);
            $assetList->setOrderKey('LENGTH(`path`)', false);
            $assetList->setOrder('ASC');

            for ($i = 0; $i < ceil($assetList->getTotalCount() / $filesPerJob); $i++) {
                $jobs[] = [[
                    'url' => $this->generateUrl('catlyn_admin_asset_downloadaszipaddfiles'),
                    'method' => 'GET',
                    'params' => [
                        'id' => $asset->getId(),
                        'selectedIds' => implode(',', $selectedIds),
                        'offset' => $i * $filesPerJob,
                        'limit' => $filesPerJob,
                        'jobId' => $jobId,
                    ],
                ]];
            }
        }

        return $this->adminJson([
            'success' => true,
            'jobs' => $jobs,
            'jobId' => $jobId,
        ]);
    }

    #[Route(path: '/download-as-zip-add-files', name: 'catlyn_admin_asset_downloadaszipaddfiles', methods: ['GET'])]
    public function downloadAsZipAddFilesAction(Request $request): JsonResponse
    {
        $zipFile = CATLYN_SYSTEM_TEMP_DIRECTORY . '/download-zip-' . RequestParams::get($request, 'jobId') . '.zip';
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));
        $success = false;

        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }

        if ($asset->isAllowed('view')) {
            $zip = new \ZipArchive();
            if (!is_file($zipFile)) {
                $zipState = $zip->open($zipFile, \ZipArchive::CREATE);
            } else {
                $zipState = $zip->open($zipFile);
            }

            if ($zipState === true) {
                $parentPath = $asset->getRealFullPath();
                if ($asset->getId() == 1) {
                    $parentPath = '';
                }

                $db = \Catlyn\Db::get();
                $conditionFilters = [];

                $selectedIds = RequestParams::get($request, 'selectedIds', []);

                if (!empty($selectedIds)) {
                    $selectedIds = explode(',', $selectedIds);
                    $quotedSelectedIds = [];
                    foreach ($selectedIds as $selectedId) {
                        if ($selectedId) {
                            $quotedSelectedIds[] = $db->quote($selectedId);
                        }
                    }
                    //add a condition if id numbers are specified
                    $conditionFilters[] = 'id IN (' . implode(',', $quotedSelectedIds) . ')';
                }
                $conditionFilters[] = "`type` != 'folder' AND `path` like " . $db->quote(Helper::escapeLike($parentPath) . '/%');
                if (!$this->getAdminUser()->isAdmin()) {
                    $userIds = $this->getAdminUser()->getRoles();
                    $userIds[] = $this->getAdminUser()->getId();
                    $conditionFilters[] = ' (
                       (select list from users_workspaces_asset where userId in (' . implode(',', $userIds) . ') and LOCATE(CONCAT(`path`, filename),cpath)=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                       OR
                       (select list from users_workspaces_asset where userId in (' . implode(',', $userIds) . ') and LOCATE(cpath,CONCAT(`path`, filename))=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                    )';
                }

                $condition = implode(' AND ', $conditionFilters);

                $assetList = new Asset\Listing();
                $assetList->setCondition($condition);
                $assetList->setOrderKey('LENGTH(`path`) ASC, id ASC', false);
                $assetList->setOffset((int)RequestParams::get($request, 'offset'));
                $assetList->setLimit((int)RequestParams::get($request, 'limit'));

                foreach ($assetList as $a) {
                    if ($a->isAllowed('view')) {
                        if (!$a instanceof Asset\Folder) {
                            // add the file with the relative path to the parent directory
                            $zip->addFile($a->getLocalFile(), preg_replace('@^' . preg_quote($asset->getRealPath(), '@') . '@i', '', $a->getRealFullPath()));
                        }
                    }
                }

                $zip->close();
                $success = true;
            }
        }

        return $this->adminJson([
            'success' => $success,
        ]);
    }

    /**
     * Download all assets contained in the folder with parameter id as ZIP file.
     * The suggested filename is either [folder name].zip or assets.zip for the root folder.
     */
    #[Route(path: '/download-as-zip', name: 'catlyn_admin_asset_downloadaszip', methods: ['GET'])]
    public function downloadAsZipAction(Request $request): BinaryFileResponse
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));
        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }
        $zipFile = CATLYN_SYSTEM_TEMP_DIRECTORY . '/download-zip-' . RequestParams::get($request, 'jobId') . '.zip';
        $suggestedFilename = $asset->getFilename();
        if (empty($suggestedFilename)) {
            $suggestedFilename = 'assets';
        }

        $response = new BinaryFileResponse($zipFile);
        $response->headers->set('Content-Type', 'application/zip');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $suggestedFilename . '.zip');
        $response->deleteFileAfterSend(true);

        return $response;
    }

    #[Route(path: '/import-zip', name: 'catlyn_admin_asset_importzip', methods: ['POST'])]
    public function importZipAction(Request $request, TranslatorInterface $translator): Response
    {
        $jobId = uniqid();
        $filesPerJob = 5;
        $jobs = [];
        $asset = Asset::getById((int) RequestParams::get($request, 'parentId'));

        if (!is_file($_FILES['Filedata']['tmp_name'])) {
            return $this->adminJson([
                'success' => false,
                'message' => 'Something went wrong, please check upload_max_filesize and post_max_size in your php.ini as well as the write permissions on the file system',
            ]);
        }

        if (!$asset) {
            throw $this->createNotFoundException('Parent asset not found');
        }

        if (!$asset->isAllowed('create')) {
            throw $this->createAccessDeniedException('not allowed to create');
        }

        $zipFile = CATLYN_SYSTEM_TEMP_DIRECTORY . '/' . $jobId . '.zip';

        copy($_FILES['Filedata']['tmp_name'], $zipFile);

        $zip = new \ZipArchive;
        $retCode = $zip->open($zipFile);
        if ($retCode === true) {
            $jobAmount = ceil($zip->numFiles / $filesPerJob);
            for ($i = 0; $i < $jobAmount; $i++) {
                $jobs[] = [[
                    'url' => $this->generateUrl('catlyn_admin_asset_importzipfiles'),
                    'method' => 'POST',
                    'params' => [
                        'parentId' => $asset->getId(),
                        'offset' => $i * $filesPerJob,
                        'limit' => $filesPerJob,
                        'jobId' => $jobId,
                        'last' => (($i + 1) >= $jobAmount) ? 'true' : '',
                        'allowOverwrite' => RequestParams::get($request, 'allowOverwrite') ? RequestParams::get($request, 'allowOverwrite') : 'false',
                    ],
                ]];
            }
            $zip->close();

            // here we have to use this method and not the JSON action helper ($this->_helper->json()) because this will add
            // Content-Type: application/json which fires a download window in most browsers, because this is a normal POST
            // request and not XHR where the content-type doesn't matter
            $responseJson = $this->encodeJson([
                'success' => true,
                'jobs' => $jobs,
                'jobId' => $jobId,
            ]);

            return new Response($responseJson);
        } else {
            return $this->adminJson([
                'success' => false,
                'message' => $translator->trans('could_not_open_zip_file', [], 'admin'),
            ]);
        }
    }

    #[Route(path: '/import-zip-files', name: 'catlyn_admin_asset_importzipfiles', methods: ['POST'])]
    public function importZipFilesAction(Request $request, Filesystem $filesystem): JsonResponse
    {
        $jobId = RequestParams::get($request, 'jobId');
        $limit = (int)RequestParams::get($request, 'limit');
        $offset = (int)RequestParams::get($request, 'offset');
        $importAsset = Asset::getById((int) RequestParams::get($request, 'parentId'));
        $zipFile = CATLYN_SYSTEM_TEMP_DIRECTORY . '/' . $jobId . '.zip';
        $tmpDir = CATLYN_SYSTEM_TEMP_DIRECTORY . '/zip-import';

        if (!is_dir($tmpDir)) {
            $filesystem->mkdir($tmpDir);
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipFile) === true) {
            for ($i = $offset; $i < ($offset + $limit); $i++) {
                $path = $zip->getNameIndex($i);

                if (str_starts_with($path, '__MACOSX/') || str_ends_with($path, '/Thumbs.db') || str_ends_with($path, '/.DS_Store')) {
                    continue;
                }

                if ($path !== false) {
                    if ($zip->extractTo($tmpDir . '/', $path)) {
                        $tmpFile = $tmpDir . '/' . preg_replace('@^/@', '', $path);

                        $filename = Element\Service::getValidKey(basename($path), 'asset');

                        $relativePath = '';
                        if (dirname($path) != '.') {
                            $relativePath = dirname($path);
                        }

                        $parentPath = $importAsset->getRealFullPath() . '/' . preg_replace('@^/@', '', $relativePath);
                        $parent = Asset\Service::createFolderByPath($parentPath);

                        // check for duplicate filename
                        if (RequestParams::get($request, 'allowOverwrite') && RequestParams::get($request, 'allowOverwrite') !== 'true') {
                            $filename = $this->getSafeFilename($parent->getRealFullPath(), $filename);
                        }

                        if ($parent->isAllowed('create')) {
                            if (RequestParams::get($request, 'allowOverwrite') && RequestParams::get($request, 'allowOverwrite') === 'true'
                                && Asset\Service::pathExists($parent->getRealFullPath().'/'.$filename)) {
                                $asset = Asset::getByPath($parent->getRealFullPath().'/'.$filename);
                                $asset->setStream(fopen($tmpFile, 'rb', false, File::getContext()));
                                $asset->save();
                            } else {
                                Asset::create($parent->getId(), [
                                    'filename' => $filename,
                                    'sourcePath' => $tmpFile,
                                    'userOwner' => $this->getAdminUser()->getId(),
                                    'userModification' => $this->getAdminUser()->getId(),
                                ]);
                            }

                            @unlink($tmpFile);
                        } else {
                            Logger::debug('prevented creating asset because of missing permissions');
                        }
                    }
                }
            }
            $zip->close();
        }

        if (RequestParams::get($request, 'last')) {
            unlink($zipFile);
        }

        return $this->adminJson([
            'success' => true,
        ]);
    }

    #[Route(path: '/clear-thumbnail', name: 'catlyn_admin_asset_clearthumbnail', methods: ['POST'])]
    public function clearThumbnailAction(Request $request): JsonResponse
    {
        $success = false;

        if ($asset = Asset::getById((int) RequestParams::get($request, 'id'))) {
            if (method_exists($asset, 'clearThumbnails')) {
                if (!$asset->isAllowed('publish')) {
                    throw $this->createAccessDeniedException('not allowed to publish');
                }

                $asset->clearThumbnails(true); // force clear
                $asset->save();

                $success = true;
            }
        }

        return $this->adminJson(['success' => $success]);
    }

    #[Route(path: '/grid-proxy', name: 'catlyn_admin_asset_gridproxy', methods: ['GET', 'POST', 'PUT'])]
    public function gridProxyAction(Request $request, EventDispatcherInterface $eventDispatcher, GridHelperService $gridHelperService, CsrfProtectionHandler $csrfProtection): JsonResponse
    {
        $allParams = array_merge($request->request->all(), $request->query->all());

        $filterPrepareEvent = new GenericEvent($this, [
            'requestParams' => $allParams,
        ]);
        $language = RequestParams::get($request, 'language') != 'default' ? RequestParams::get($request, 'language') : null;

        $eventDispatcher->dispatch($filterPrepareEvent, AdminEvents::ASSET_LIST_BEFORE_FILTER_PREPARE);

        $allParams = $filterPrepareEvent->getArgument('requestParams');

        $loader = \Catlyn::getContainer()->get('catlyn.implementation_loader.asset.metadata.data');

        if (isset($allParams['data']) && $allParams['data']) {
            $csrfProtection->checkCsrfToken($request);
            if ($allParams['xaction'] == 'update') {
                try {
                    $data = $this->decodeJson($allParams['data']);

                    $updateEvent = new GenericEvent($this, [
                        'data' => $data,
                        'processed' => false,
                    ]);

                    $eventDispatcher->dispatch($updateEvent, AdminEvents::ASSET_LIST_BEFORE_UPDATE);

                    $processed = $updateEvent->getArgument('processed');

                    if ($processed) {
                        // update already processed by event handler
                        return $this->adminJson(['success' => true]);
                    }

                    $data = $updateEvent->getArgument('data');

                    // save
                    $asset = Asset::getById($data['id']);

                    if (!$asset) {
                        throw $this->createNotFoundException('Asset not found');
                    }

                    if (!$asset->isAllowed('publish')) {
                        throw $this->createAccessDeniedException("Permission denied. You don't have the rights to save this asset.");
                    }

                    $metadata = $asset->getMetadata(null, null, false, true);
                    $dirty = false;

                    unset($data['id']);
                    foreach ($data as $key => $value) {
                        $fieldDef = explode('~', $key);
                        $key = $fieldDef[0];
                        if (isset($fieldDef[1])) {
                            $language = ($fieldDef[1] == 'none' ? '' : $fieldDef[1]);
                        }

                        foreach ($metadata as $idx => &$em) {
                            if ($em['name'] == $key && $em['language'] == $language) {
                                try {
                                    $dataImpl = $loader->build($em['type']);
                                    $value = $dataImpl->getDataFromListfolderGrid($value, $em);
                                } catch (UnsupportedException $le) {
                                    Logger::error('could not resolve metadata implementation for ' . $em['type']);
                                }

                                $em['data'] = $value;
                                $dirty = true;

                                break;
                            }
                        }

                        if (!$dirty) {
                            $defaulMetadata = ['title', 'alt', 'copyright'];
                            if (in_array($key, $defaulMetadata)) {
                                $newEm = [
                                    'name' => $key,
                                    'language' => $language,
                                    'type' => 'input',
                                    'data' => $value,
                                ];

                                try {
                                    $dataImpl = $loader->build($newEm['type']);
                                    $newEm['data'] = $dataImpl->getDataFromListfolderGrid($value, $newEm);
                                } catch (UnsupportedException $le) {
                                    Logger::error('could not resolve metadata implementation for ' . $newEm['type']);
                                }

                                $metadata[] = $newEm;

                                $dirty = true;
                            } else {
                                $predefined = Model\Metadata\Predefined::getByName($key);
                                if ($predefined && (empty($predefined->getTargetSubtype())
                                        || $predefined->getTargetSubtype() == $asset->getType())) {
                                    $newEm = [
                                        'name' => $key,
                                        'language' => $language,
                                        'type' => $predefined->getType(),
                                        'data' => $value,
                                    ];

                                    try {
                                        $dataImpl = $loader->build($newEm['type']);
                                        $newEm['data'] = $dataImpl->getDataFromListfolderGrid($value, $newEm);
                                    } catch (UnsupportedException $le) {
                                        Logger::error('could not resolve metadata implementation for ' . $newEm['type']);
                                    }

                                    $metadata[] = $newEm;
                                    $dirty = true;
                                }
                            }
                        }
                    }

                    if ($dirty) {
                        $metadataEvent = new GenericEvent($this, [
                            'id' => $asset->getId(),
                            'metadata' => $metadata,
                        ]);
                        $eventDispatcher->dispatch($metadataEvent, AdminEvents::ASSET_METADATA_PRE_SET);

                        // $metadata = Asset\Service::minimizeMetadata($metadata, "grid");
                        $asset->setMetadataRaw($metadata);
                        $asset->save();

                        return $this->adminJson(['success' => true]);
                    }

                    return $this->adminJson(['success' => false, 'message' => 'something went wrong.']);
                } catch (\Exception $e) {
                    return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
                }
            }
        } else {
            $list = $gridHelperService->prepareAssetListingForGrid($allParams, $this->getAdminUser());

            $beforeListLoadEvent = new GenericEvent($this, [
                'list' => $list,
                'context' => $allParams,
            ]);
            $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::ASSET_LIST_BEFORE_LIST_LOAD);
            /** @var Asset\Listing $list */
            $list = $beforeListLoadEvent->getArgument('list');

            $list->load();

            $assets = [];
            foreach ($list->getAssets() as $index => $asset) {
                // Like for treeGetChildrenByIdAction, so we respect isAllowed method which can be extended (object DI) for custom permissions, so relying only users_workspaces_asset is insufficient and could lead security breach
                if ($asset->isAllowed('list')) {
                    $a = GridData\Asset::getData($asset, $allParams['fields'], $allParams['language'] ?? '');
                    $assets[] = $a;
                }
            }

            $result = ['data' => $assets, 'success' => true, 'total' => $list->getTotalCount()];

            $afterListLoadEvent = new GenericEvent($this, [
                'list' => $result,
                'context' => $allParams,
            ]);
            $eventDispatcher->dispatch($afterListLoadEvent, AdminEvents::ASSET_LIST_AFTER_LIST_LOAD);
            $result = $afterListLoadEvent->getArgument('list');

            return $this->adminJson($result);
        }

        return $this->adminJson(['success' => false]);
    }

    #[Route(path: '/get-text', name: 'catlyn_admin_asset_gettext', methods: ['GET'])]
    public function getTextAction(Request $request): JsonResponse
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));

        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }

        if (!$asset->isAllowed('view')) {
            throw $this->createAccessDeniedException('not allowed to view');
        }

        $page = RequestParams::get($request, 'page');
        $text = null;
        if ($asset instanceof Asset\Document) {
            $text = $asset->getText($page);
        }

        return $this->adminJson(['success' => 'true', 'text' => $text]);
    }

    public function onKernelControllerEvent(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $this->checkActionPermission($event, 'assets', [
            'getImageThumbnailAction', 'getVideoThumbnailAction', 'getDocumentThumbnailAction',
        ]);

        $this->_assetService = new Asset\Service($this->getAdminUser());
    }

    /**
     * @throws ValidationException
     */
    private function validateManyToManyRelationAssetType(array $context, string $filename, string $sourcePath): void
    {
        if (isset($context['containerType'], $context['objectId'], $context['fieldname'])
            && 'object' === $context['containerType']
            && $object = Concrete::getById($context['objectId'])
        ) {
            $fieldDefinition = $object->getClass()->getFieldDefinition($context['fieldname']);
            if (!$fieldDefinition instanceof ManyToManyRelation) {
                return;
            }

            $mimeType = MimeTypes::getDefault()->guessMimeType($sourcePath);
            $type = Asset::getTypeFromMimeMapping($mimeType, $filename);

            $allowedAssetTypes = $fieldDefinition->getAssetTypes();
            $allowedAssetTypes = array_column($allowedAssetTypes, 'assetTypes');

            if (
                !(
                    $fieldDefinition->getAssetsAllowed()
                    && ($allowedAssetTypes === [] || in_array($type, $allowedAssetTypes, true))
                )
            ) {
                throw new ValidationException(sprintf('Invalid relation in field `%s` [type: %s]', $context['fieldname'], $type));
            }
        }
    }
}
