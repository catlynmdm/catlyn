/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 * @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

catlyn.registerNS("catlyn.asset.metadata.data.select");
/**
 * @private
 */
catlyn.asset.metadata.data.select = Class.create(catlyn.asset.metadata.data.data, {

    type: "select",

    allowIn: {
        predefined: true,
        custom: false
    }
});
