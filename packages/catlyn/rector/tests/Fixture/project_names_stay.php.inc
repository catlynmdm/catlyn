<?php

namespace App\Service;

use Pimcore\Log\ApplicationLogger;

class Sync
{
    public function __construct(private ApplicationLogger $logger)
    {
    }

    public function run($db): void
    {
        $db->update('abacus_import_product', ['isActiveInPimcore' => 1, 'pimcore_id' => 5, 'pimcore_path' => '/x']);
        $db->fetchAll('SELECT p.priceOnPimcore, p.pimcore_id FROM t p WHERE p.lastUpdatedOnPimcore > 0');
        $queue = 'pimcore_local';
        $own = 'App\Security\PimcoreAdminBridgeUserProvider';
        $file = 'pimcore-dev.xml';
        $route = 'pimcore_admin_login';
        $param = 'pimcore_admin_bundle.firewall_settings';
        $icon = 'pimcore_icon_object pimcore_nav_icon_tag';
        $key = ['pimcore_user' => 1, 'pimcore_object' => 2];
    }
}
-----
<?php

namespace App\Service;

use Catlyn\Bundle\ApplicationLoggerBundle\ApplicationLogger;

class Sync
{
    public function __construct(private ApplicationLogger $logger)
    {
    }

    public function run($db): void
    {
        $db->update('abacus_import_product', ['isActiveInPimcore' => 1, 'pimcore_id' => 5, 'pimcore_path' => '/x']);
        $db->fetchAll('SELECT p.priceOnPimcore, p.pimcore_id FROM t p WHERE p.lastUpdatedOnPimcore > 0');
        $queue = 'pimcore_local';
        $own = 'App\Security\PimcoreAdminBridgeUserProvider';
        $file = 'pimcore-dev.xml';
        $route = 'catlyn_admin_login';
        $param = 'catlyn_admin_bundle.firewall_settings';
        $icon = 'catlyn_icon_object catlyn_nav_icon_tag';
        $key = ['pimcore_user' => 1, 'pimcore_object' => 2];
    }
}
