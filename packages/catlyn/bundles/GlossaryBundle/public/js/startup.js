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


