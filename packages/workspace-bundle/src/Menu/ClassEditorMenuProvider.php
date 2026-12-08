<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Menu;

use Catlyn\Model\User;
use Vezo\CatlynWorkspaceBundle\Controller\Api\ClassEditorController;

/** Classes, under Configuration. */
class ClassEditorMenuProvider implements MenuProviderInterface
{
    public function items(User $user): iterable
    {
        yield new MenuItem('class-editor', 'configuration', 'nav.classEditor', path: '/class-editor', icon: 'class', permission: ClassEditorController::PERMISSION, order: 20);
    }
}
