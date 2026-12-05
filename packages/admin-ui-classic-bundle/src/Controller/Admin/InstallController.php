<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Bundle\AdminBundle\Controller\Admin;

use Doctrine\DBAL\Connection;
use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Tool\Requirements;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/install")
 *
 * @internal
 */
class InstallController extends AdminAbstractController
{
    /**
     * @Route("/check", name="catlyn_admin_install_check", methods={"GET", "POST"})
     */
    public function checkAction(Request $request, Connection $db, ?Profiler $profiler): Response
    {
        if ($profiler) {
            $profiler->disable();
        }

        $viewParams = Requirements::checkAll($db);
        $viewParams['headless'] = $request->query->getBoolean('headless') || $request->request->getBoolean('headless');

        return $this->render('@CatlynAdmin/admin/install/check.html.twig', $viewParams);
    }
}
