<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Security;

final class Permissions
{
    public const CATEGORY = 'Product Workspace';

    public const ACCESS = 'catlyn_workspace_access';
    public const CONFIGURE = 'catlyn_workspace_configure_classes';
    public const SHARED_VIEWS = 'catlyn_workspace_manage_shared_views';
    public const BULK_EDIT = 'catlyn_workspace_bulk_edit';
    public const EXPORT = 'catlyn_workspace_export';

    public const ALL = [self::ACCESS, self::CONFIGURE, self::SHARED_VIEWS, self::BULK_EDIT, self::EXPORT];

    /** Opens the classic ExtJS admin at /admin. Admins always may. */
    public const CLASSIC_ADMIN = 'catlyn_classic_admin_access';
}
