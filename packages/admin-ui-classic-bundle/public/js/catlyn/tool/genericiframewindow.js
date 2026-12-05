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

catlyn.registerNS("catlyn.tool.genericiframewindow");
/**
 * @private
 */
catlyn.tool.genericiframewindow = Class.create({

    initialize: function (id, src, iconCls, title) {

        this.id = id;
        this.src = src;
        this.iconCls = iconCls;
        this.title = title;

        this.getTabPanel();
    },

    activate: function () {
        var tabPanel = Ext.getCmp("catlyn_panel_tabs");
        tabPanel.setActiveItem("catlyn_iframe_" + this.id);
    },

    getTabPanel: function () {

        var toolbar = Ext.create('Ext.Toolbar', {
            cls: 'catlyn_main_toolbar',
            items: [{
                text: t("reload"),
                iconCls: "catlyn_icon_reload",
                handler: this.reload.bind(this)
            }, {
                text: t("open"),
                iconCls: "catlyn_icon_open",
                handler: function () {
                    window.open(Ext.get("catlyn_iframe_frame_" + this.id).dom.getAttribute("src"));
                }.bind(this)
            }]
        });

        if (!this.panel) {
            this.panel = new Ext.Panel({
                id: "catlyn_iframe_" + this.id,
                title: this.title,
                iconCls: this.iconCls,
                border: false,
                layout: "fit",
                closable:true,
                bodyCls: "catlyn_overflow_scrolling",
                html: '<iframe src="about:blank" frameborder="0" style="width:100%;" id="catlyn_iframe_frame_'
                                    + this.id + '"></iframe>',
                tbar: toolbar
            });

            this.panel.on("resize", this.setLayoutFrameDimensions.bind(this));
            this.panel.on("afterrender", this.reload.bind(this));

            var tabPanel = Ext.getCmp("catlyn_panel_tabs");
            tabPanel.add(this.panel);
            tabPanel.setActiveItem("catlyn_iframe_" + this.id);

            this.panel.on("destroy", function () {
                catlyn.globalmanager.remove(this.id);
            }.bind(this));

            catlyn.layout.refresh();
        }

        return this.panel;
    },

    setLayoutFrameDimensions: function (el, width, height, rWidth, rHeight) {
        Ext.get("catlyn_iframe_frame_" + this.id).setStyle({
            height: (height - 55) + "px"
        });
    },

    reload: function () {
        try {
            Ext.get("catlyn_iframe_frame_" + this.id).dom.src = this.src;
        }
        catch (e) {
            console.log(e);
        }
    }

});
