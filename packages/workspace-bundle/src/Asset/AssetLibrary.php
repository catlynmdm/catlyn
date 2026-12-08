<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Asset;

use Catlyn\Model\Asset;
use Catlyn\Model\User;
use Catlyn\Tool;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Vezo\CatlynWorkspaceBundle\FieldType\AssetPresenter;

/**
 * Reads the asset library: folders, filtered asset pages and one asset in full.
 * Workspace rights are applied in SQL, the way Catlyn decides them for one asset,
 * so page sizes and totals are right for every user.
 */
final class AssetLibrary
{
    public const TILE_THUMBNAIL = 'catlyn_workspace_tile';

    /** Asset types Catlyn knows, for the type filter. */
    public const TYPES = ['image', 'video', 'audio', 'document', 'text', 'archive', 'unknown'];

    /** Metadata the library edits per language; the names the classic admin predefines. */
    public const METADATA = ['title', 'alt', 'copyright'];

    private const SORTS = ['name' => 'a.filename', 'date' => 'a.modificationDate', 'type' => 'a.type'];

    public function __construct(private Connection $db)
    {
    }

    /** @return list<array{id: int, name: string, path: string, hasChildren: bool}> */
    public function folders(User $user, Asset\Folder $parent): array
    {
        [$rights, $params] = $this->rights($user, 'list');
        $rows = $this->db->fetchAllAssociative(
            "SELECT a.id, a.filename, CONCAT(a.path, a.filename) AS full,
                EXISTS(SELECT 1 FROM assets c WHERE c.parentId = a.id AND c.type = 'folder') AS sub
             FROM assets a WHERE a.parentId = ? AND a.type = 'folder' AND $rights ORDER BY a.filename",
            [$parent->getId(), ...$params],
        );

        return array_map(static fn (array $r) => [
            'id' => (int) $r['id'],
            'name' => (string) $r['filename'],
            'path' => (string) $r['full'],
            'hasChildren' => (bool) $r['sub'],
        ], $rows);
    }

    /**
     * One page of the assets in a folder, or below it with $deep.
     *
     * @return array{assets: list<array>, total: int}
     */
    public function page(User $user, Asset\Folder $folder, bool $deep, string $q, ?string $type, int $offset, int $limit, string $sort, bool $desc): array
    {
        [$rights, $params] = $this->rights($user, 'view');
        $where = ["a.type <> 'folder'", $rights];
        if ($deep) {
            $base = $folder->getId() === 1 ? '/' : $folder->getRealFullPath() . '/';
            $where[] = 'a.path LIKE ?';
            $params[] = addcslashes($base, '\\%_') . '%';
        } else {
            $where[] = 'a.parentId = ?';
            $params[] = $folder->getId();
        }
        if ($q !== '') {
            $where[] = 'LOWER(a.filename) LIKE ?';
            $params[] = '%' . addcslashes(mb_strtolower($q), '\\%_') . '%';
        }
        if ($type !== null && in_array($type, self::TYPES, true)) {
            $where[] = 'a.type = ?';
            $params[] = $type;
        }
        $sql = ' FROM assets a WHERE ' . implode(' AND ', $where);
        $total = (int) $this->db->fetchOne('SELECT COUNT(*)' . $sql, $params);
        $order = (self::SORTS[$sort] ?? self::SORTS['name']) . ($desc ? ' DESC' : ' ASC') . ', a.id';
        $ids = $this->db->fetchFirstColumn('SELECT a.id' . $sql . " ORDER BY $order LIMIT " . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset), $params);

        $assets = [];
        foreach ($ids as $id) {
            $asset = Asset::getById((int) $id);
            if ($asset) {
                $assets[] = self::tile($asset);
            }
        }

        return ['assets' => $assets, 'total' => $total];
    }

    /** An asset in full, for the detail drawer. */
    public function detail(User $user, Asset $asset): array
    {
        $out = self::tile($asset) + [
            'preview' => $asset instanceof Asset\Image ? $asset->getThumbnail(AssetPresenter::DETAIL_THUMBNAIL)->getPath(['deferredAllowed' => true]) : null,
            'creationDate' => $asset->getCreationDate(),
            'parentId' => $asset->getParentId(),
            'folder' => $asset->getParent()?->getRealFullPath() ?? '/',
            'versionCount' => $asset->getVersionCount(),
            'metadata' => $this->metadata($asset),
            'usage' => $this->usage($user, $asset),
            'permissions' => [
                'rename' => $asset->isAllowed('rename', $user),
                'move' => $asset->isAllowed('settings', $user),
                'edit' => $asset->isAllowed('publish', $user),
                'delete' => $asset->isAllowed('delete', $user),
            ],
        ];
        if ($asset instanceof Asset\Image) {
            $out['dimensions'] = ['width' => $asset->getWidth(), 'height' => $asset->getHeight()];
        }

        return $out;
    }

    public static function tile(Asset $asset): array
    {
        $out = AssetPresenter::present($asset, AssetPresenter::GRID_THUMBNAIL);
        if ($asset instanceof Asset\Image) {
            $out['thumbnail'] = $asset->getThumbnail(self::TILE_THUMBNAIL)->getPath(['deferredAllowed' => true]);
        }
        $out['modificationDate'] = $asset->getModificationDate();
        $out['extension'] = strtolower(pathinfo((string) $asset->getFilename(), PATHINFO_EXTENSION));

        return $out;
    }

    /** @return array<string, array<string, string>> name => locale => value */
    public function metadata(Asset $asset): array
    {
        $out = [];
        foreach (self::METADATA as $name) {
            foreach (Tool::getValidLanguages() as $locale) {
                $value = $asset->getMetadata($name, $locale, true);
                $out[$name][$locale] = is_scalar($value) ? (string) $value : '';
            }
        }

        return $out;
    }

    /** @param array<string, array<string, mixed>> $values */
    public function setMetadata(Asset $asset, array $values): void
    {
        $locales = Tool::getValidLanguages();
        $keep = array_values(array_filter($asset->getMetadata(null, null, false, true) ?? [], static fn (array $m) =>
            !in_array($m['name'] ?? null, self::METADATA, true) || !in_array($m['language'] ?? null, $locales, true)));
        $asset->setMetadataRaw($keep);
        foreach (self::METADATA as $name) {
            foreach ($locales as $locale) {
                $value = trim((string) ($values[$name][$locale] ?? $this->metadata($asset)[$name][$locale] ?? ''));
                if ($value !== '') {
                    $asset->addMetadata($name, 'input', $value, $locale);
                }
            }
        }
    }

    /** Elements that use the asset; objects carry their class for a link. */
    public function usage(User $user, Asset $asset): array
    {
        $rows = $asset->getDependencies()->getRequiredByWithPath(0, 50, 'path', 'ASC');
        $classes = [];
        $objectIds = array_map(static fn (array $r) => (int) $r['id'], array_filter($rows, static fn (array $r) => $r['type'] === 'object'));
        if ($objectIds) {
            $classes = $this->db->fetchAllKeyValue('SELECT id, className FROM objects WHERE id IN (?)', [$objectIds], [ArrayParameterType::INTEGER]);
        }

        return [
            'total' => $asset->getDependencies()->getRequiredByTotalCount(),
            'items' => array_map(static fn (array $r) => [
                'id' => (int) $r['id'],
                'type' => (string) $r['type'],
                'path' => (string) $r['path'],
                'className' => $classes[(int) $r['id']] ?? null,
            ], $rows),
        ];
    }

    /**
     * SQL that keeps the assets a user may see: admins see all, others need a workspace
     * entry on the asset or above it with the right set; the longest path wins.
     *
     * @return array{0: string, 1: list<int>}
     */
    private function rights(User $user, string $right): array
    {
        if ($user->isAdmin()) {
            return ['1 = 1', []];
        }
        $ids = array_map('intval', [$user->getId(), ...$user->getRoles()]);
        $full = 'CONCAT(a.path, a.filename)';
        $in = implode(',', array_fill(0, count($ids), '?'));
        // 'list' shows a folder in the tree; 'view' opens the asset
        $column = $right === 'list' ? '`list`' : '`view`';

        return [
            "COALESCE((SELECT w.$column FROM users_workspaces_asset w WHERE w.userId IN ($in)"
            . " AND (w.cpath = '/' OR w.cpath = $full OR LEFT($full, CHAR_LENGTH(w.cpath) + 1) = CONCAT(w.cpath, '/'))"
            . ' ORDER BY CHAR_LENGTH(w.cpath) DESC, w.userId = ? DESC LIMIT 1), 0) = 1',
            [...$ids, $user->getId()],
        ];
    }
}
