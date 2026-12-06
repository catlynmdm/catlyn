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

namespace Catlyn\Bundle\XliffBundle\Event;

final class XliffEvents
{
    /**
     * @Event("Catlyn\Bundle\XliffBundle\Event\Model\TranslationXliffEvent")
     *
     * @var string
     */
    const XLIFF_ATTRIBUTE_SET_EXPORT = 'catlyn.translation.xliff.attribute_set_export';

    /**
     * @Event("Catlyn\Bundle\XliffBundle\Event\Model\TranslationXliffEvent")
     *
     * @var string
     */
    const XLIFF_ATTRIBUTE_SET_IMPORT = 'catlyn.translation.xliff.attribute_set_import';
}
