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

catlyn.registerNS("catlyn.bundle.wordexport.startup");
/**
 * @private
 */
catlyn.bundle.wordexport.startup = Class.create({
    initialize: function () {
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
    },

    preMenuBuild: function (e) {

        let menu = e.detail.menu;
        let that = this;
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");
        if (user.isAllowed("word_export") && perspectiveCfg.inToolbar("extras.word_export")) {
            menu.extras.items.some(function(item, index) {
                if (item.itemId === 'catlyn_menu_extras_translations'){
                    menu.extras.items[index].menu.items.push({
                        text: "Microsoft® Word " + t("export"),
                        iconCls: "catlyn_nav_icon_word_export",
                        priority: 25,
                        itemId: 'catlyn_menu_extras_translations_word_export',
                        handler: that.wordExport
                    });
                    return true;
                }
            });
        }
    },

    wordExport: function () {
        try {
            catlyn.globalmanager.get("bundle_word_export").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("bundle_word_export", new catlyn.bundle.wordexport.settings());
        }
    }
})

const catlynBundleWordExport = new catlyn.bundle.wordexport.startup();