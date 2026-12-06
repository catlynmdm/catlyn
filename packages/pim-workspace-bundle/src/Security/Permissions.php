<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Security;

final class Permissions
{
    public const CATEGORY = 'Product Workspace';

    public const ACCESS = 'vezo_pim_workspace';
    public const CONFIGURE = 'vezo_pim_configure_classes';
    public const SHARED_VIEWS = 'vezo_pim_manage_shared_views';
    public const BULK_EDIT = 'vezo_pim_bulk_edit';
    public const EXPORT = 'vezo_pim_export';

    public const ALL = [self::ACCESS, self::CONFIGURE, self::SHARED_VIEWS, self::BULK_EDIT, self::EXPORT];
}
