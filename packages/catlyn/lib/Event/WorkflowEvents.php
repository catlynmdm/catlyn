<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace Catlyn\Event;

final class WorkflowEvents
{
    /**
     * Fired BEFORE a global action happens in the workflow. use this to hook into actions globally and define
     * your own logic. i.e. validation or checks on other system vars
     *
     * @Event("Catlyn\Event\Workflow\GlobalActionEvent")
     *
     * @var string
     */
    const PRE_GLOBAL_ACTION = 'catlyn.workflow.preGlobalAction';

    /**
     * 	Fired AFTER a global action happens in the workflow. Use this to hook into actions globally and
     * define your own logic. i.e. trigger an email or maintenance job.
     *
     * @Event("Catlyn\Event\Workflow\GlobalActionEvent")
     *
     * @var string
     */
    const POST_GLOBAL_ACTION = 'catlyn.workflow.postGlobalAction';
}
