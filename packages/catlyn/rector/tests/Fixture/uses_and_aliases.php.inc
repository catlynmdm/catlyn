<?php

namespace App\Controller;

use Pimcore\Controller\FrontendController;
use Pimcore\Model\DataObject;
use Pimcore\Model\Asset as PimcoreAsset;
use Pimcore\Bundle\SeoBundle\PimcoreSeoBundle;
use Pimcore\Model\{Document, Element\Service};

/**
 * @property \Pimcore\Model\Document\Page $page
 */
class DefaultController extends FrontendController
{
    /**
     * @param DataObject\Product $product
     * @return \Pimcore\Model\Asset[]
     */
    public function list(DataObject\Product $product): array
    {
        $products = new DataObject\Product\Listing();
        $asset = PimcoreAsset::getById(1);
        $bundle = PimcoreSeoBundle::class;
        $document = \Pimcore\Model\Document::getById(1);
        $path = Service::getElementType($document);

        return [\Pimcore::getKernel(), $products, $asset, $bundle, Document::getById(2), $path];
    }
}
-----
<?php

namespace App\Controller;

use Catlyn\Controller\FrontendController;
use Catlyn\Model\DataObject;
use Catlyn\Model\Asset as PimcoreAsset;
use Catlyn\Bundle\SeoBundle\CatlynSeoBundle;
use Catlyn\Model\{Document, Element\Service};

/**
 * @property \Catlyn\Model\Document\Page $page
 */
class DefaultController extends FrontendController
{
    /**
     * @param DataObject\Product $product
     * @return \Catlyn\Model\Asset[]
     */
    public function list(DataObject\Product $product): array
    {
        $products = new DataObject\Product\Listing();
        $asset = PimcoreAsset::getById(1);
        $bundle = CatlynSeoBundle::class;
        $document = \Catlyn\Model\Document::getById(1);
        $path = Service::getElementType($document);

        return [\Catlyn::getKernel(), $products, $asset, $bundle, Document::getById(2), $path];
    }
}
