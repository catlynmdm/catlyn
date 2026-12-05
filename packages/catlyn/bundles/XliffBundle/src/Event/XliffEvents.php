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
