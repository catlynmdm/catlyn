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
