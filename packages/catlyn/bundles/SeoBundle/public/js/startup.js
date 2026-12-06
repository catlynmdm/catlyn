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


catlyn.registerNS("catlyn.bundle.seo.startup");

/**
 * @private
 */
catlyn.bundle.seo.startup = Class.create({
    initialize: function () {
        document.addEventListener(catlyn.events.preRegisterKeyBindings, this.registerKeyBinding.bind(this));
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
    },

    preMenuBuild: function (e) {
        let menu = e.detail.menu;
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");

        if (perspectiveCfg.inToolbar("marketing") && perspectiveCfg.inToolbar("marketing.seo")) {
            let seoMenu = [];

            if (user.isAllowed("documents") && user.isAllowed("seo_document_editor") && perspectiveCfg.inToolbar("marketing.seo.documents")) {
                seoMenu.push({
                    text: t("seo_document_editor"),
                    iconCls: "catlyn_nav_icon_document_seo",
                    itemId: 'catlyn_menu_marketing_seo_document_editor',
                    handler: this.showDocumentSeo
                });
            }

            if (user.isAllowed("robots.txt") && perspectiveCfg.inToolbar("marketing.seo.robots")) {
                seoMenu.push({
                    text: t("robots.txt"),
                    iconCls: "catlyn_nav_icon_robots",
                    itemId: 'catlyn_menu_marketing_seo_robots_txt',
                    handler: this.showRobotsTxt
                });
            }

            if (user.isAllowed("http_errors") && perspectiveCfg.inToolbar("marketing.seo.httperrors")) {
                seoMenu.push({
                    text: t("http_errors"),
                    iconCls: "catlyn_nav_icon_httperrorlog",
                    itemId: 'catlyn_menu_marketing_seo_http_errors',
                    handler: this.showHttpErrorLog
                });
            }

            // get index of marketing.targeting
            if (seoMenu.length > 0) {
                menu.marketing.items.push({
                    text: t("search_engine_optimization"),
                    iconCls: "catlyn_nav_icon_seo",
                    priority: 25,
                    itemId: 'catlyn_menu_marketing_seo',
                    hideOnClick: false,
                    menu: {
                        cls: "catlyn_navigation_flyout",
                        shadow: false,
                        items: seoMenu
                    }
                });
            }
        }

        if (menu.extras && user.isAllowed("redirects") && perspectiveCfg.inToolbar("extras.redirects")) {
            menu.extras.items.push({
                text: t("redirects"),
                iconCls: "catlyn_nav_icon_redirects",
                priority: 5,
                itemId: 'catlyn_menu_extras_redirects',
                handler: this.editRedirects
            });
        }

    },

    showDocumentSeo: function () {
        try {
            catlyn.globalmanager.get("bundle_seo_seopanel").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("bundle_seo_seopanel", new catlyn.bundle.seo.seopanel());
        }
    },

    showRobotsTxt: function () {
        try {
            catlyn.globalmanager.get("bundle_seo_robotstxt").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("bundle_seo_robotstxt", new catlyn.bundle.seo.robotstxt());
        }
    },

    showHttpErrorLog: function () {
        try {
            catlyn.globalmanager.get("bundle_seo_http_error_log").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("bundle_seo_http_error_log", new catlyn.bundle.seo.httpErrorLog());
        }
    },

    registerKeyBinding: function(e) {
        const user = catlyn.globalmanager.get('user');

        if (user.isAllowed("documents") && user.isAllowed("seo_document_editor")) {
            catlyn.helpers.keyBindingMapping.seoDocumentEditor = function() {
                catlynBundleSeo.showDocumentSeo();
            }
        }

        if (user.isAllowed("robots.txt")) {
            catlyn.helpers.keyBindingMapping.robots = function() {
                catlynBundleSeo.showRobotsTxt();
            }
        }

        if (user.isAllowed("http_errors")) {
            catlyn.helpers.keyBindingMapping.httpErrorLog = function() {
                catlynBundleSeo.showHttpErrorLog();
            }
        }

    },

    editRedirects: function () {

        try {
            catlyn.globalmanager.get("redirects").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("redirects", new catlyn.settings.redirects());
        }
    },
})

const catlynBundleSeo = new catlyn.bundle.seo.startup();