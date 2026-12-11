<?php

namespace App;

use Pimcore\Bundle\DataHubBundle\PimcoreDataHubBundle;
use Pimcore\Model\DataObject\Product;

class Kernel
{
    public function bundles(): array
    {
        return [PimcoreDataHubBundle::class, 'Pimcore\Bundle\DataHubBundle\Configuration', Product::class];
    }
}
-----
<?php

namespace App;

use Pimcore\Bundle\DataHubBundle\PimcoreDataHubBundle;
use Catlyn\Model\DataObject\Product;

class Kernel
{
    public function bundles(): array
    {
        return [PimcoreDataHubBundle::class, 'Pimcore\Bundle\DataHubBundle\Configuration', Product::class];
    }
}
