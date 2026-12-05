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

catlyn.registerNS("catlyn.element.tag.configuration");
/**
 * @private
 */
catlyn.element.tag.configuration = Class.create({

    initialize: function() {
        var tabPanel = Ext.getCmp("catlyn_panel_tabs");
        tabPanel.add(this.getLayout());
        tabPanel.setActiveItem("tag_configuration");

        this.getLayout().on("destroy", function () {
            catlyn.globalmanager.remove("element_tag_configuration");
        });

        catlyn.layout.refresh();
    },

    activate: function () {
        var tabPanel = Ext.getCmp("catlyn_panel_tabs");
        tabPanel.setActiveItem("tag_configuration");
    },

    getLayout: function () {

        if (this.layout == null) {

            var tree = new catlyn.element.tag.tree();

            this.layout = new Ext.Panel({
                id: "tag_configuration",
                title: t('element_tag_configuration'),
                iconCls: "catlyn_icon_element_tags",
                items: [tree.getLayout()],
                layout: "border",
                closable: true
            });

            tree.setFilterFieldWidth(340);
        }

        return this.layout;
    }
});
