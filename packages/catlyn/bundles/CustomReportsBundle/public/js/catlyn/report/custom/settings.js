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

catlyn.registerNS("catlyn.bundle.customreports.custom.settings");
/**
 * @private
 */
catlyn.bundle.customreports.custom.settings = Class.create({

    initialize: function (parent) {
        this.getPanel();
    },

    activate: function () {
        var tabPanel = Ext.getCmp("catlyn_panel_tabs");
        tabPanel.setActiveItem("catlyn_custom_reports_settings");
    },

    getPanel: function () {

        var editor = new catlyn.bundle.customreports.custom.panel();

        if (!this.panel) {
            this.panel = new Ext.Panel({
                id: "catlyn_custom_reports_settings",
                title: t("custom_reports"),
                iconCls: "catlyn_icon_reports",
                layout: "fit",
                closable:true,
                items: [editor.getTabPanel()]
            });

            var tabPanel = Ext.getCmp("catlyn_panel_tabs");
            tabPanel.add(this.panel);
            tabPanel.setActiveItem("catlyn_custom_reports_settings");

            this.panel.on("destroy", function () {
                catlyn.globalmanager.remove("custom_reports_settings");
            }.bind(this));

            catlyn.layout.refresh();
        }

        return this.panel;
    }
});
