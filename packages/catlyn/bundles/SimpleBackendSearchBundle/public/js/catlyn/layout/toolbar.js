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

catlyn.registerNS('catlyn.bundle.search.layout.toolbar');

/**
 * @private
 */
catlyn.bundle.search.layout.toolbar = Class.create({
    initialize: function (menu) {
        this.perspectiveCfg = catlyn.globalmanager.get('perspective');
        this.user = catlyn.globalmanager.get('user');
        this.searchRegistry = catlyn.globalmanager.get('searchImplementationRegistry');
        this.menu = menu;

        this.createSearchEntry();
    },

    createSearchEntry: function () {
        if (this.perspectiveCfg.inToolbar("search")) {
            const searchItems = [];

            if ((this.user.isAllowed("documents") ||
                this.user.isAllowed("assets") ||
                this.user.isAllowed("objects")) &&
                this.perspectiveCfg.inToolbar("search.quickSearch")) {
                searchItems.push({
                    text: t("quicksearch"),
                    iconCls: "catlyn_nav_icon_quicksearch",
                    itemId: 'catlyn_menu_search_quick_search',
                    handler: function () {
                        this.searchRegistry.showQuickSearch();
                    }.bind(this)
                });
                searchItems.push('-');
            }

            const searchAction = function (type) {
                catlyn.globalmanager.get('searchImplementationRegistry').openItemSelector(
                    false,
                    function (selection) {
                        catlyn.helpers.openElement(selection.id, selection.type, selection.subtype);
                    },
                    {type: [type]},
                    {
                        asTab: true,
                        context: {
                            scope: "globalSearch"
                        }
                    }
                );
            };

            if (this.user.isAllowed("documents") && this.perspectiveCfg.inToolbar("search.documents")) {
                searchItems.push({
                    text: t("documents"),
                    iconCls: "catlyn_nav_icon_document",
                    itemId: 'catlyn_menu_search_documents',
                    handler: searchAction.bind(this, "document")
                });
            }

            if (this.user.isAllowed("assets") && this.perspectiveCfg.inToolbar("search.assets")) {
                searchItems.push({
                    text: t("assets"),
                    iconCls: "catlyn_nav_icon_asset",
                    itemId: 'catlyn_menu_search_assets',
                    handler: searchAction.bind(this, "asset")
                });
            }

            if (this.user.isAllowed("objects") && this.perspectiveCfg.inToolbar("search.objects")) {
                searchItems.push({
                    text: t("data_objects"),
                    iconCls: "catlyn_nav_icon_object",
                    itemId: 'catlyn_menu_search_data_objects',
                    handler: searchAction.bind(this, "object")
                });
            }

            if (searchItems.length > 0) {
                this.menu.search = {
                    label: t('search'),
                    iconCls: 'catlyn_main_nav_icon_search',
                    items: searchItems,
                    shadow: false,
                    cls: "catlyn_navigation_flyout"
                };
            }
        }
    }
});