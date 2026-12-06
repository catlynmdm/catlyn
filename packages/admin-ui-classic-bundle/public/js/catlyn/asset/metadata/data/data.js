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

catlyn.registerNS("catlyn.asset.metadata.data.data");
/**
 * @private
 */
catlyn.asset.metadata.data.data = Class.create({

    allowIn: {
        predefined: true,
        custom: true
    },

    getType: function () {
        return this.type;
    },

    getIconClass: function () {
        return "catlyn_icon_" + this.getType();
    },

    getTypeName: function () {
        return t(this.getType());
    }
});
