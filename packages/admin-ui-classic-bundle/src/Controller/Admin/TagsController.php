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
use Catlyn\Bundle\AdminBundle\Event\AdminEvents;
use Catlyn\Http\RequestParams;
use Catlyn\Model\Element\Tag;
use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 *
 * @internal
 */
#[Route(path: '/tags')]
class TagsController extends AdminAbstractController
{
    #[Route(path: '/add', name: 'catlyn_admin_tags_add', methods: ['POST'])]
    public function addAction(Request $request): JsonResponse
    {
        $this->checkPermission('tags_configuration');

        try {
            $tag = new Tag();
            $tag->setName(strip_tags(RequestParams::get($request, 'text', '')));
            $tag->setParentId((int)RequestParams::get($request, 'parentId'));
            $tag->save();

            return $this->adminJson(['success' => true, 'id' => $tag->getId()]);
        } catch (\Exception $e) {
            return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/delete', name: 'catlyn_admin_tags_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request): JsonResponse
    {
        $this->checkPermission('tags_configuration');

        $tag = Tag::getById((int) RequestParams::get($request, 'id'));
        if ($tag) {
            $tag->delete();

            return $this->adminJson(['success' => true]);
        } else {
            throw $this->createNotFoundException('Tag with ID ' . RequestParams::get($request, 'id') . ' not found.');
        }
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/update', name: 'catlyn_admin_tags_update', methods: ['PUT'])]
    public function updateAction(Request $request): JsonResponse
    {
        $this->checkPermission('tags_configuration');

        $tag = Tag::getById((int) RequestParams::get($request, 'id'));
        if ($tag) {
            $parentId = RequestParams::get($request, 'parentId');
            if ($parentId || $parentId === '0') {
                $tag->setParentId((int)$parentId);
            }
            if (RequestParams::get($request, 'text')) {
                $tag->setName(strip_tags(RequestParams::get($request, 'text', '')));
            }

            $tag->save();

            return $this->adminJson(['success' => true]);
        } else {
            throw $this->createNotFoundException('Tag with ID ' . RequestParams::get($request, 'id') . ' not found.');
        }
    }

    #[Route(path: '/tree-get-children-by-id', name: 'catlyn_admin_tags_treegetchildrenbyid', methods: ['GET'])]
    public function treeGetChildrenByIdAction(Request $request): JsonResponse
    {
        $showSelection = RequestParams::get($request, 'showSelection') == 'true';
        $assignmentCId = (int)RequestParams::get($request, 'assignmentCId');
        $assignmentCType = strip_tags(RequestParams::get($request, 'assignmentCType', ''));

        $recursiveChildren = false;
        $assignedTagIds = [];
        if ($assignmentCId && $assignmentCType) {
            $assignedTags = Tag::getTagsForElement($assignmentCType, $assignmentCId);

            foreach ($assignedTags as $assignedTag) {
                $assignedTagIds[$assignedTag->getId()] = $assignedTag;
            }
        }

        $tagList = new Tag\Listing();
        if (RequestParams::get($request, 'node')) {
            $tagList->setCondition('parentId = ?', (int)RequestParams::get($request, 'node'));
        } else {
            $tagList->setCondition('ISNULL(parentId) OR parentId = 0');
        }
        $tagList->setOrderKey('name');

        if (!empty(RequestParams::get($request, 'filter'))) {
            $filterIds = [0];
            $filterTagList = new Tag\Listing();
            $filterTagList->setCondition('LOWER(`name`) LIKE ?', ['%' . $filterTagList->escapeLike(mb_strtolower(RequestParams::get($request, 'filter'))) . '%']);
            foreach ($filterTagList->load() as $filterTag) {
                if ($filterTag->getParentId() === 0) {
                    $filterIds[] = $filterTag->getId();
                } else {
                    $ids = explode('/', $filterTag->getIdPath());
                    if (isset($ids[1])) {
                        $filterIds[] = (int)$ids[1];
                    }
                }
            }

            $filterIds = array_unique(array_values($filterIds));
            $tagList->setCondition('id IN('.implode(',', $filterIds).')');
            $recursiveChildren = true;
        }

        $tags = [];
        foreach ($tagList->load() as $tag) {
            $tags[] = $this->convertTagToArray($tag, $showSelection, $assignedTagIds, true, $recursiveChildren);
        }

        return $this->adminJson($tags);
    }

    protected function convertTagToArray(Tag $tag, bool $showSelection, array $assignedTagIds, bool $loadChildren = false, bool $recursiveChildren = false): array
    {
        $hasChildren = $tag->hasChildren();

        $tagArray = [
            'id' => $tag->getId(),
            'text' => $tag->getName(),
            'path' => $tag->getNamePath(),
            'expandable' => $hasChildren,
            'leaf' => !$hasChildren,
            'iconCls' => 'catlyn_icon_element_tags',
            'qtipCfg' => [
                'title' => 'ID: ' . $tag->getId(),
            ],
        ];

        if ($showSelection) {
            $tagArray['checked'] = isset($assignedTagIds[$tag->getId()]);
        }

        if ($hasChildren && $loadChildren) {
            $children = $tag->getChildren();
            $loadChildren = $recursiveChildren;
            foreach ($children as $child) {
                $tagArray['children'][] = $this->convertTagToArray($child, $showSelection, $assignedTagIds, $loadChildren, $recursiveChildren);
            }
        }

        return $tagArray;
    }

    #[Route(path: '/load-tags-for-element', name: 'catlyn_admin_tags_loadtagsforelement', methods: ['GET'])]
    public function loadTagsForElementAction(Request $request): JsonResponse
    {
        $assginmentCId = (int)RequestParams::get($request, 'assignmentCId');
        $assginmentCType = strip_tags(RequestParams::get($request, 'assignmentCType', ''));

        $assignedTagArray = [];
        if ($assginmentCId && $assginmentCType) {
            $assignedTags = Tag::getTagsForElement($assginmentCType, $assginmentCId);

            foreach ($assignedTags as $assignedTag) {
                $assignedTagArray[] = $this->convertTagToArray($assignedTag, false, []);
            }
        }

        return $this->adminJson($assignedTagArray);
    }

    #[Route(path: '/add-tag-to-element', name: 'catlyn_admin_tags_addtagtoelement', methods: ['PUT'])]
    public function addTagToElementAction(Request $request): JsonResponse
    {
        $assginmentCId = (int)RequestParams::get($request, 'assignmentElementId');
        $assginmentCType = strip_tags(RequestParams::get($request, 'assignmentElementType', ''));
        $tagId = (int)RequestParams::get($request, 'tagId');

        $tag = Tag::getById($tagId);
        if ($tag) {
            Tag::addTagToElement($assginmentCType, $assginmentCId, $tag);

            return $this->adminJson(['success' => true, 'id' => $tag->getId()]);
        } else {
            return $this->adminJson(['success' => false]);
        }
    }

    #[Route(path: '/remove-tag-from-element', name: 'catlyn_admin_tags_removetagfromelement', methods: ['DELETE'])]
    public function removeTagFromElementAction(Request $request): JsonResponse
    {
        $assginmentCId = (int)RequestParams::get($request, 'assignmentElementId');
        $assginmentCType = strip_tags(RequestParams::get($request, 'assignmentElementType', ''));
        $tagId = (int)RequestParams::get($request, 'tagId');

        $tag = Tag::getById($tagId);
        if ($tag) {
            Tag::removeTagFromElement($assginmentCType, $assginmentCId, $tag);

            return $this->adminJson(['success' => true, 'id' => $tag->getId()]);
        } else {
            return $this->adminJson(['success' => false]);
        }
    }

    #[Route(path: '/get-batch-assignment-jobs', name: 'catlyn_admin_tags_getbatchassignmentjobs', methods: ['GET'])]
    public function getBatchAssignmentJobsAction(Request $request, EventDispatcherInterface $eventDispatcher): JsonResponse
    {
        $elementId = (int)RequestParams::get($request, 'elementId');
        $elementType = strip_tags(RequestParams::get($request, 'elementType', ''));

        $idList = [];
        switch ($elementType) {
            case 'object':
                $object = \Catlyn\Model\DataObject::getById($elementId);
                if ($object) {
                    $idList = $this->getSubObjectIds($object, $eventDispatcher);
                }

                break;
            case 'asset':
                $asset = \Catlyn\Model\Asset::getById($elementId);
                if ($asset) {
                    $idList = $this->getSubAssetIds($asset, $eventDispatcher);
                }

                break;
            case 'document':
                $document = \Catlyn\Model\Document::getById($elementId);
                if ($document) {
                    $idList = $this->getSubDocumentIds($document, $eventDispatcher);
                }

                break;
        }

        $size = 2;
        $offset = 0;
        $idListParts = [];
        while ($offset < count($idList)) {
            $idListParts[] = array_slice($idList, $offset, $size);
            $offset += $size;
        }

        return $this->adminJson(['success' => true, 'idLists' => $idListParts, 'totalCount' => count($idList)]);
    }

    /**
     * @return int[]
     */
    private function getSubObjectIds(\Catlyn\Model\DataObject\AbstractObject $object, EventDispatcherInterface $eventDispatcher): array
    {
        $childrenList = new \Catlyn\Model\DataObject\Listing();
        $condition = '`path` LIKE ?';
        if (!$this->getAdminUser()->isAdmin()) {
            $userIds = $this->getAdminUser()->getRoles();
            $userIds[] = $this->getAdminUser()->getId();
            $condition .= ' AND (
                (SELECT `view` FROM users_workspaces_object WHERE userId IN (' . implode(',', $userIds) . ') and LOCATE(CONCAT(`path`,`key`),cpath)=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                    OR
                (SELECT `view` FROM users_workspaces_object WHERE userId IN (' . implode(',', $userIds) . ') and LOCATE(cpath,CONCAT(`path`,`key`))=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
             )';
        }

        $childrenList->setCondition($condition, $childrenList->escapeLike($object->getRealFullPath()) . '/%');

        $beforeListLoadEvent = new GenericEvent($this, [
            'list' => $childrenList,
            'context' => [],
        ]);
        $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::OBJECT_LIST_BEFORE_LIST_LOAD);
        /** @var \Catlyn\Model\DataObject\Listing $childrenList */
        $childrenList = $beforeListLoadEvent->getArgument('list');

        return $childrenList->loadIdList();
    }

    /**
     * @return int[]
     */
    private function getSubAssetIds(\Catlyn\Model\Asset $asset, EventDispatcherInterface $eventDispatcher): array
    {
        $childrenList = new \Catlyn\Model\Asset\Listing();
        $condition = '`path` LIKE ?';
        if (!$this->getAdminUser()->isAdmin()) {
            $userIds = $this->getAdminUser()->getRoles();
            $userIds[] = $this->getAdminUser()->getId();
            $condition .= ' AND (
                (SELECT `view` FROM users_workspaces_asset WHERE userId IN (' . implode(',', $userIds) . ') and LOCATE(CONCAT(`path`,filename),cpath)=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                    OR
                (SELECT `view` FROM users_workspaces_asset WHERE userId IN (' . implode(',', $userIds) . ') and LOCATE(cpath,CONCAT(`path`,filename))=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
            )';
        }

        $childrenList->setCondition($condition, $childrenList->escapeLike($asset->getRealFullPath()) . '/%');

        $beforeListLoadEvent = new GenericEvent($this, [
            'list' => $childrenList,
            'context' => [],
        ]);
        $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::ASSET_LIST_BEFORE_LIST_LOAD);
        /** @var \Catlyn\Model\Asset\Listing $childrenList */
        $childrenList = $beforeListLoadEvent->getArgument('list');

        return $childrenList->loadIdList();
    }

    /**
     * @return int[]
     */
    private function getSubDocumentIds(\Catlyn\Model\Document $document, EventDispatcherInterface $eventDispatcher): array
    {
        $childrenList = new \Catlyn\Model\Document\Listing();
        $condition = '`path` LIKE ?';
        if (!$this->getAdminUser()->isAdmin()) {
            $userIds = $this->getAdminUser()->getRoles();
            $userIds[] = $this->getAdminUser()->getId();
            $condition .= ' AND (
                (SELECT `view` FROM users_workspaces_document WHERE userId IN (' . implode(',', $userIds) . ') and LOCATE(CONCAT(`path`,`key`),cpath)=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
                    OR
                (SELECT `view` FROM users_workspaces_document WHERE userId IN (' . implode(',', $userIds) . ') and LOCATE(cpath,CONCAT(`path`,`key`))=1  ORDER BY LENGTH(cpath) DESC LIMIT 1)=1
            )';
        }

        $childrenList->setCondition($condition, $childrenList->escapeLike($document->getRealFullPath()) . '/%');

        $beforeListLoadEvent = new GenericEvent($this, [
            'list' => $childrenList,
            'context' => [],
        ]);
        $eventDispatcher->dispatch($beforeListLoadEvent, AdminEvents::DOCUMENT_LIST_BEFORE_LIST_LOAD);
        /** @var \Catlyn\Model\Document\Listing $childrenList */
        $childrenList = $beforeListLoadEvent->getArgument('list');

        return $childrenList->loadIdList();
    }

    #[Route(path: '/do-batch-assignment', name: 'catlyn_admin_tags_dobatchassignment', methods: ['PUT'])]
    public function doBatchAssignmentAction(Request $request): JsonResponse
    {
        $cType = strip_tags(RequestParams::get($request, 'elementType', ''));
        $assignedTags = json_decode(RequestParams::get($request, 'assignedTags'));
        $elementIds = json_decode(RequestParams::get($request, 'childrenIds'));
        $doCleanupTags = RequestParams::get($request, 'removeAndApply') == 'true';

        Tag::batchAssignTagsToElement($cType, $elementIds, $assignedTags, $doCleanupTags);

        return $this->adminJson(['success' => true]);
    }
}
