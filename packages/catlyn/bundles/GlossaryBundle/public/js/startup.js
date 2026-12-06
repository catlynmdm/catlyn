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

catlyn.registerNS("catlyn.bundle.glossary.startup");
/**
 * @private
 */
catlyn.bundle.glossary.startup = Class.create({

    initialize: function () {
        document.addEventListener(catlyn.events.preRegisterKeyBindings, this.registerKeyBinding.bind(this));
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
    },

    preMenuBuild: function (e) {
        let menu = e.detail.menu;
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");

        if (menu.extras && user.isAllowed("glossary") && perspectiveCfg.inToolbar("extras.glossary")) {
            menu.extras.items.push({
                text: t("glossary"),
                iconCls: "catlyn_nav_icon_glossary",
                priority: 5,
                itemId: 'catlyn_menu_extras_glossary',
                handler: this.editGlossary,
            });
        }
    },

    editGlossary: function() {
        try {
            catlyn.globalmanager.get("bundle_glossary").activate();
        } catch (e) {
            catlyn.globalmanager.add("bundle_glossary", new catlyn.bundle.glossary.settings());
        }
    },

    registerKeyBinding: function(e) {
        const user = catlyn.globalmanager.get('user');
        if (user.isAllowed("glossary")) {
            catlyn.helpers.keyBindingMapping.glossary = function() {
                catlynBundleGlossary.editGlossary();
            }
        }
    }
})

const catlynBundleGlossary = new catlyn.bundle.glossary.startup();


