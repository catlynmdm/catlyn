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

final class DataObjectEvents
{
    /**
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.dataobject.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.dataobject.postAdd';

    /**
     * Arguments:
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_ADD_FAILURE = 'catlyn.dataobject.postAddFailure';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.dataobject.preUpdate';

    /**
     * Arguments:
     *  - validationExceptions | ValidationException[] | Validation exceptions from field definition validation.
     *  - message | string | Prefix before validation messages. Defaults to 'Validation failed: '.
     *  - separator | string | Separator between validation messages. Defaults to ' / '.
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const PRE_UPDATE_VALIDATION_EXCEPTION = 'catlyn.dataobject.preUpdateValidationException';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *  - oldPath | the old full path in case the path has changed
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.dataobject.postUpdate';

    /**
     * Arguments:
     *  - saveVersionOnly | is set if method saveVersion() was called instead of save()
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_UPDATE_FAILURE = 'catlyn.dataobject.postUpdateFailure';

    /**
     * @Event("Catlyn\Event\Model\DataObjectDeleteInfoEvent")
     *
     * @var string
     */
    const DELETE_INFO = 'catlyn.dataobject.deleteInfo';

    /**
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.dataobject.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.dataobject.postDelete';

    /**
     * Arguments:
     *  - exception | exception object
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_DELETE_FAILURE = 'catlyn.dataobject.postDeleteFailure';

    /**
     * Arguments:
     *  - params | array | contains the values that were passed to getById() as the second parameter
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_LOAD = 'catlyn.dataobject.postLoad';

    /**
     * Arguments:
     *  - target_element | Catlyn\Model\AbstractObject | contains the target object used in copying process
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const PRE_COPY = 'catlyn.dataobject.preCopy';

    /**
     * Arguments:
     *  - base_element | Catlyn\Model\AbstractObject | contains the base object used in copying process
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_COPY = 'catlyn.dataobject.postCopy';

    /**
     * Arguments:
     *  - objectData | array | contains the export data of the object
     *  - context | array | context information - default ['source' => 'catlyn-export']
     *  - requestedLanguage | string | requested language
     *  - helperDefinitions | array | containing the column definition from the grid view
     *  - localeService | \Catlyn\Localization\LocaleService
     *  - returnMappedFieldNames | bool | if "true" the objectData is an associative array, otherwise it is an indexed array
     *
     * @Event("Catlyn\Event\Model\DataObjectEvent")
     *
     * @var string
     */
    const POST_CSV_ITEM_EXPORT = 'catlyn.dataobject.postCsvItemExport';
}
