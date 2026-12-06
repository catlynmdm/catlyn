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



catlyn.registerNS("catlyn.object.helpers.layout");
/**
 * @private
 */
catlyn.object.helpers.layout = {

    /**
     * specify which children a layout can have
     * @param source
    */
    getRawAllowedTypes : function () {
        return {
            accordion: ["panel", "region", "tabpanel", "text", "iframe"],
            fieldset: ["data", "text", "iframe"],
            fieldcontainer: ["data", "text", "iframe"],
            panel: ["data", "region", "tabpanel", "button", "accordion", "fieldset", "fieldcontainer", "panel", "text", "html", "iframe"],
            region: ["panel", "accordion", "tabpanel", "text", "localizedfields", "iframe"],
            tabpanel: ["panel", "region", "accordion", "text", "localizedfields", "iframe", "tabpabel"],
            button: [],
            text: [],
            root: ["panel", "region", "tabpanel", "accordion", "text", "iframe", "button", "fieldcontainer", "fieldset"],
            localizedfields: ["data", "panel", "tabpanel", "accordion", "fieldset", "fieldcontainer", "text", "region", "button", "iframe"],
            block: ["data", "panel", "tabpanel", "accordion", "fieldset", "fieldcontainer", "text", "region", "button", "iframe"]
        };
    },

    getAllowedTypes : function (source) {
        const allowedTypes = this.getRawAllowedTypes();

        const prepareClassLayoutContextMenu = new CustomEvent(catlyn.events.prepareClassLayoutContextMenu, {
            detail: {
                allowedTypes: allowedTypes,
                source: source
            }
        });

        document.dispatchEvent(prepareClassLayoutContextMenu);

        return allowedTypes;
    }
};
