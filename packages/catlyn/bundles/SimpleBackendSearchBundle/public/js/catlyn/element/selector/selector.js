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

catlyn.registerNS('catlyn.bundle.search.element.selector.selector');

/**
 * @private
 */
catlyn.bundle.search.element.selector.selector = Class.create({
    initialize: function (multiselect, callback, restrictions, config) {
        this.initialRestrictions = restrictions ? restrictions: {};
        this.callback = callback;
        this.restrictions = restrictions;
        this.multiselect = multiselect;
        this.config = typeof config != "undefined" ? config : {};

        if(!this.multiselect) {
            this.multiselect = false;
        }

        const possibleClassRestrictions = [];
        const classStore = catlyn.globalmanager.get("object_types_store");
        classStore.each(function (rec) {
            possibleClassRestrictions.push(rec.data.text);
        });

        const restrictionDefaults = {
            type: ["document","asset","object"],
            subtype: {
                document: catlyn.globalmanager.get('document_search_types'),
                asset: catlyn.globalmanager.get('asset_search_types'),
                object: catlyn.globalmanager.get('object_search_types')
            },
            specific: {
                classes: possibleClassRestrictions // put here all classes from global class store ...
            }
        };

        if(!this.restrictions) {
            this.restrictions = restrictionDefaults;
        }

        this.restrictions = Ext.applyIf(this.restrictions, restrictionDefaults);

        if(!this.callback) {
            this.callback = function () {};
            //throw "";
        }

        this.panel = new Ext.Panel({
            tbar: this.getToolbar(),
            border: false,
            layout: "fit"
        });

        let windowWidth = 1000;
        if(this.multiselect) {
            windowWidth = 1250;
        }

        let title = t('search');
        let iconCls = 'catlyn_icon_search';
        if (this.restrictions.type && this.restrictions.type.length == 1) {
            title = t(this.restrictions.type[0] + '_search');
            iconCls = 'catlyn_icon_' + this.restrictions.type[0] + ' catlyn_icon_overlay_search'
        }

        if(this.config["asTab"]) {
            let myTabId = "catlyn_search_" + uniqid();
            this.tabPanel = new Ext.Panel({
                id: myTabId,
                iconCls: iconCls,
                title: title,
                border: false,
                layout: "fit",
                items: [this.panel],
                closable:true
            });

            const tabPanel = Ext.getCmp("catlyn_panel_tabs");
            tabPanel.add(this.tabPanel);
            tabPanel.setActiveItem(myTabId);

            this.tabPanel.add(this.panel);

            catlyn.layout.refresh();
        } else {
            this.window = new Ext.Window({
                width: windowWidth,
                height: 550,
                title: title,
                modal: true,
                layout: "fit",
                items: [this.panel]
            });
            this.window.show();
        }

        const user = catlyn.globalmanager.get("user");

        if(in_array("document", this.restrictions.type) && user.isAllowed("documents")) {
            this.searchDocuments();
        }
        else if(in_array("asset", this.restrictions.type) && user.isAllowed("assets")) {
            this.searchAssets();
        }
        else if(in_array("object", this.restrictions.type) && user.isAllowed("objects")) {
            this.searchObjects();
        }
    },

    getToolbar: function () {
        const user = catlyn.globalmanager.get("user");
        let toolbar;
        const items = [];
        this.toolbarbuttons = {};

        if(in_array("document", this.restrictions.type) && user.isAllowed("documents")) {
            this.toolbarbuttons.document = new Ext.Button({
                text: t("documents"),
                handler: this.searchDocuments.bind(this),
                iconCls: "catlyn_icon_document",
                enableToggle: true
            });
            items.push(this.toolbarbuttons.document);
        }

        if(in_array("asset", this.restrictions.type) && user.isAllowed("assets")) {
            items.push("-");
            this.toolbarbuttons.asset = new Ext.Button({
                text: t("assets"),
                handler: this.searchAssets.bind(this),
                iconCls: "catlyn_icon_asset",
                enableToggle: true
            });
            items.push(this.toolbarbuttons.asset);
        }

        if(in_array("object", this.restrictions.type) && user.isAllowed("objects")) {
            items.push("-");
            this.toolbarbuttons.object = new Ext.Button({
                text: t("data_objects"),
                handler: this.searchObjects.bind(this),
                iconCls: "catlyn_icon_object",
                enableToggle: true
            });
            items.push(this.toolbarbuttons.object);
        }

        if(items.length > 2) {
            toolbar = {
                items: items
            };
        }

        return toolbar;
    },

    setSearch: function (panel) {
        delete this.current;
        this.panel.removeAll();
        this.panel.add(panel);

        this.panel.updateLayout();
    },

    resetToolbarButtons: function () {
        if(this.toolbarbuttons.document) {
            this.toolbarbuttons.document.toggle(false);
        }
        if(this.toolbarbuttons.asset) {
            this.toolbarbuttons.asset.toggle(false);
        }
        if(this.toolbarbuttons.object) {
            this.toolbarbuttons.object.toggle(false);
        }
    },

    searchDocuments: function () {
        this.resetToolbarButtons();
        this.toolbarbuttons.document.toggle(true);

        this.current = new catlyn.bundle.search.element.selector.document(this);
    },

    searchAssets: function () {
        this.resetToolbarButtons();
        this.toolbarbuttons.asset.toggle(true);

        this.current = new catlyn.bundle.search.element.selector.asset(this);
    },

    searchObjects: function () {
        this.resetToolbarButtons();
        this.toolbarbuttons.object.toggle(true);

        this.current = new catlyn.bundle.search.element.selector.object(this);
    },

    commitData: function (data) {
        this.callback(data);
        if(this.window) {
            this.window.close();
        }
    }
});