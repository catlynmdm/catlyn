<?php

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Enterprise License (PEL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 * @license    http://www.pimcore.org/license     GPLv3 and PEL
 */

namespace App;

use Catlyn\Bundle\AdminBundle\CatlynAdminBundle;
use Catlyn\Bundle\QuillBundle\CatlynQuillBundle;
use Catlyn\HttpKernel\BundleCollection\BundleCollection;
use Catlyn\Kernel as CatlynKernel;

class Kernel extends CatlynKernel
{
    /**
     * Adds bundles to register to the bundle collection. The collection is able
     * to handle priorities and environment specific bundles.
     *
     */
    public function registerBundlesToCollection(BundleCollection $collection): void
    {
        if (class_exists(CatlynAdminBundle::class)) {
            $collection->addBundle(new CatlynAdminBundle(), 60);
        }
        if (class_exists(CatlynQuillBundle::class)) {
            $collection->addBundle(new CatlynQuillBundle());
        }
    }
}
