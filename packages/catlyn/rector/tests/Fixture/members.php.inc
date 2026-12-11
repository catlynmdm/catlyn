<?php

namespace App\Controller;

use Pimcore\Controller\UserAwareController;
use Pimcore\Http\Request\Resolver\PimcoreContextResolver;

class AdminController extends UserAwareController
{
    public function show(): array
    {
        return [$this->getPimcoreUser(), PimcoreContextResolver::ATTRIBUTE_PIMCORE_CONTEXT, PimcoreContextResolver::CONTEXT_ADMIN];
    }
}
-----
<?php

namespace App\Controller;

use Catlyn\Controller\UserAwareController;
use Catlyn\Http\Request\Resolver\CatlynContextResolver;

class AdminController extends UserAwareController
{
    public function show(): array
    {
        return [$this->getCatlynUser(), CatlynContextResolver::ATTRIBUTE_CATLYN_CONTEXT, CatlynContextResolver::CONTEXT_ADMIN];
    }
}
