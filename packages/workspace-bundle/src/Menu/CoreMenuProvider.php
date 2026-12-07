<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Menu;

use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\User;
use Doctrine\DBAL\Connection;
use Vezo\CatlynWorkspaceBundle\Config\ClassConfigRepository;
use Vezo\CatlynWorkspaceBundle\Security\Permissions;

/** The workspace's own entries: dashboard, one entry per data class, settings. */
class CoreMenuProvider implements MenuProviderInterface
{
    public function __construct(private Connection $db, private ClassConfigRepository $configs)
    {
    }

    public function items(User $user): iterable
    {
        yield new MenuItem('dashboard', 'overview', 'nav.dashboard', path: '/', icon: 'dashboard', order: 0);

        if ($user->isAllowed('objects')) {
            $counts = $this->db->fetchAllKeyValue(
                "SELECT classId, COUNT(*) FROM objects WHERE type IN ('object', 'variant') GROUP BY classId"
            );
            $configs = $this->configs->findAll();
            foreach ((new ClassDefinition\Listing())->load() as $class) {
                if (($configs[$class->getId()]['menu'] ?? true) === false) {
                    continue;
                }
                yield new MenuItem(
                    'class:' . $class->getName(),
                    'products',
                    $class->getTitle() ?: $class->getName(),
                    path: '/classes/' . rawurlencode($class->getName()),
                    icon: $class->getIcon() ?: 'class',
                    count: (int) ($counts[$class->getId()] ?? 0),
                );
            }
        }

        yield new MenuItem('settings', 'configuration', 'nav.settings', path: '/settings', icon: 'settings', permission: Permissions::CONFIGURE);
    }
}
