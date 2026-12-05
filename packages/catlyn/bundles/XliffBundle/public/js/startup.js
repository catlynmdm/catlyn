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
catlyn.registerNS("catlyn.bundle.xliff.startup");


catlyn.bundle.xliff.startup = Class.create({
    initialize: function () {
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
        document.addEventListener(catlyn.events.onPerspectiveEditorLoadPermissions, this.onPerspectiveEditorLoadPermissions.bind(this));
    },

    preMenuBuild: function (e) {

        let menu = e.detail.menu;
        let that = this;
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");

        if (user.isAllowed("xliff_import_export") && perspectiveCfg.inToolbar("extras.xliff_import_export")) {

            menu.extras.items.some(function(item, index) {
                if (item.itemId === 'catlyn_menu_extras_translations'){
                    menu.extras.items[index].menu.items.push({
                        text: "XLIFF " + t("export") + "/" + t("import"),
                        iconCls: "catlyn_nav_icon_translations",
                        itemId: 'catlyn_menu_extras_translations_xliff',
                        handler: that.xliffImportExport,
                        priority: 20,
                    });
                    return true;
                }
            });
        }
    },

    xliffImportExport: function() {
        try {
            catlyn.globalmanager.get("bundle_xliff").activate();
        } catch (e) {
            catlyn.globalmanager.add("bundle_xliff", new catlyn.bundle.xliff.settings());
        }
    },

    onPerspectiveEditorLoadPermissions: function (e) {
        let context = e.detail.context;
        let menu = e.detail.menu;
        let permissions = e.detail.permissions;

        if(context === 'toolbar' && menu === 'extras' &&
            permissions[context][menu].indexOf('items.xliff_import_export') === -1) {
            permissions[context][menu].push('items.xliff_import_export');
        }
    }
})

const bundle_xliff = new catlyn.bundle.xliff.startup();