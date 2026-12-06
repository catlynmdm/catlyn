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

final class AssetEvents
{
    /**
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.asset.preAdd';

    /**
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.asset.postAdd';

    /**
     * Arguments:
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_ADD_FAILURE = 'catlyn.asset.postAddFailure';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.asset.preUpdate';

    /**
     * Arguments:
     *  - metadata
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const PRE_GET_METADATA = 'catlyn.asset.preGetMetadata';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *  - oldPath | the old full path in case the path has changed
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.asset.postUpdate';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_UPDATE_FAILURE = 'catlyn.asset.postUpdateFailure';

    /**
     * @Event("Catlyn\Bundle\AdminBundle\Event\Model\AssetDeleteInfoEvent")
     *
     * @var string
     */
    const DELETE_INFO = 'catlyn.asset.deleteInfo';

    /**
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.asset.preDelete';

    /**
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.asset.postDelete';

    /**
     * Arguments:
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_DELETE_FAILURE = 'catlyn.asset.postDeleteFailure';

    /**
     * Arguments:
     *  - params | array | contains the values that were passed to getById() as the second parameter
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_LOAD = 'catlyn.asset.postLoad';

    /**
     * Arguments:
     *  - target_element | Catlyn\Model\Asset | contains the target asset used in copying process
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const PRE_COPY = 'catlyn.asset.preCopy';

    /**
     * Arguments:
     *  - base_element | Catlyn\Model\Asset | contains the base asset used in copying process
     *
     * @Event("Catlyn\Event\Model\AssetEvent")
     *
     * @var string
     */
    const POST_COPY = 'catlyn.asset.postCopy';

    /**
     * Fires after the thumbnail was created
     *
     * Arguments:
     *  - deferred | bool | Whether the thumbnail should be generated on demand or not
     *  - generated | bool | Whether a new thumbnail file was actually generated or not (from cache)
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const IMAGE_THUMBNAIL = 'catlyn.asset.image.thumbnail';

    /**
     * Fires after the image thumbnail was created
     *
     * Arguments:
     *  - deferred | bool | Whether the thumbnail should be generated on demand or not
     *  - generated | bool | Whether a new thumbnail file was actually generated or not (from cache)
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const VIDEO_IMAGE_THUMBNAIL = 'catlyn.asset.video.image-thumbnail';

    /**
     * Fires after the image thumbnail was created
     *
     * Arguments:
     *  - deferred | bool | Whether the thumbnail should be generated on demand or not
     *  - generated | bool | Whether a new thumbnail file was actually generated or not (from cache)
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const DOCUMENT_IMAGE_THUMBNAIL = 'catlyn.asset.document.image-thumbnail';

    /**
     * Fires before an asset upload created
     *
     * @Event("Catlyn\Event\Model\Asset\ResolveUploadTargetEvent")
     *
     * @var string
     */
    const RESOLVE_UPLOAD_TARGET = 'catlyn.asset.resolve-upload-target';
}
