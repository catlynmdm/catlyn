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

catlyn.registerNS("catlyn.bundle.staticroutes.startup");
/**
 * @private
 */
catlyn.bundle.staticroutes.startup = Class.create({
    initialize: function () {
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
    },

    preMenuBuild: function (e) {
        let menu = e.detail.menu;
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");

        if (user.isAllowed("routes") && perspectiveCfg.inToolbar("settings.routes")) {
            menu.settings.items.push({
                text: t("static_routes"),
                iconCls: "catlyn_nav_icon_routes",
                priority: 95,
                itemId: 'catlyn_menu_settings_static_routes',
                handler: this.editRoutes
            });
        }
    },

    editRoutes: function () {

        try {
            catlyn.globalmanager.get("bundle_staticroutes").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("bundle_staticroutes", new catlyn.bundle.staticroutes.settings());
        }
    }
})

const catlynBundleStaticroutes = new catlyn.bundle.staticroutes.startup();