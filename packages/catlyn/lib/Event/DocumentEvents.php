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

final class DocumentEvents
{
    /**
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.document.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.document.postAdd';

    /**
     * Arguments:
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_ADD_FAILURE = 'catlyn.document.postAddFailure';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.document.preUpdate';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *  - oldPath | the old full path in case the path has changed
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.document.postUpdate';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_UPDATE_FAILURE = 'catlyn.document.postUpdateFailure';

    /**
     * @Event("Catlyn\Event\Model\DocumentDeleteInfoEvent")
     *
     * @var string
     */
    const DELETE_INFO = 'catlyn.document.deleteInfo';

    /**
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.document.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.document.postDelete';

    /**
     * Arguments:
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_DELETE_FAILURE = 'catlyn.document.postDeleteFailure';

    /**
     * Arguments:
     *  - params | array | contains the values that were passed to getById() as the second parameter
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_LOAD = 'catlyn.document.postLoad';

    /**
     * Arguments:
     *  - target_element | Catlyn\Model\Document | contains the target document used in copying process
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const PRE_COPY = 'catlyn.document.preCopy';

    /**
     * Arguments:
     *  - base_element | Catlyn\Model\Document | contains the base document used in copying process
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_COPY = 'catlyn.document.postCopy';

    /**
     * The EDITABLE_NAME event is triggered when a document editable name is built.
     *
     * @Event("Catlyn\Event\Model\Document\EditableNameEvent")
     *
     */
    const EDITABLE_NAME = 'catlyn.document.editable.name';

    /**
     * The RENDERER_PRE_RENDER event is triggered before the DocumentRenderer renders a document
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const RENDERER_PRE_RENDER = 'catlyn.document.renderer.pre_render';

    /**
     * The RENDERER_POST_RENDER event is triggered after the DocumentRenderer rendered a document
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const RENDERER_POST_RENDER = 'catlyn.document.renderer.post_render';

    /**
     * The INCLUDERENDERER_PRE_RENDER event is triggered before the IncludeRenderer renders an include
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const INCLUDERENDERER_PRE_RENDER = 'catlyn.document.IncludeRenderer.pre_render';

    /**
     * Arguments:
     *  - element | \Catlyn\Mail | the catlyn mail instance
     *  - requestParams | contains the request parameters
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const EDITABLE_RENDERLET_PRE_RENDER = 'catlyn.document.editable.renderlet.pre_render';

    /**
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const PAGE_POST_SAVE_ACTION = 'catlyn.document.page.post_save_action';

    /**
     *
     * @Event("Catlyn\Event\Model\DocumentEvent")
     *
     * @var string
     */
    const POST_MOVE_ACTION = 'catlyn.document.post_move_action';
}
