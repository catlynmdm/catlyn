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

catlyn.registerNS("catlyn.settings.workflows");
/**
 * Read-only enumeration of configured workflows. Opens as a main tab, shows
 * a master grid of workflows and a details panel with places and transitions.
 */
catlyn.settings.workflows = Class.create({

    initialize: function () {
        this.getTabPanel();
    },

    activate: function () {
        Ext.getCmp("catlyn_panel_tabs").setActiveItem("catlyn_workflows_settings");
    },

    getTabPanel: function () {
        if (this.panel) {
            return this.panel;
        }

        this.store = Ext.create('Ext.data.Store', {
            fields: [
                'name', 'label', 'type',
                {name: 'supports', defaultValue: []},
                {name: 'places', defaultValue: []},
                {name: 'transitions', defaultValue: []},
                'placeCount', 'transitionCount'
            ],
            autoLoad: true,
            proxy: {
                type: 'ajax',
                url: Routing.generate('catlyn_admin_workflowconfig_list'),
                reader: {type: 'json', rootProperty: 'data'}
            }
        });

        var detailBody = Ext.create('Ext.Panel', {
            region: 'center',
            layout: 'fit',
            bodyPadding: 10,
            autoScroll: true,
            html: ''
        });

        var renderDetail = function (record) {
            if (!record) {
                detailBody.update('');
                return;
            }
            var html = '<h2>' + Ext.String.htmlEncode(record.get('label')) + ' <small>(' + Ext.String.htmlEncode(record.get('name')) + ')</small></h2>';
            html += '<p><b>' + t('workflows_settings_type') + ':</b> ' + Ext.String.htmlEncode(record.get('type')) + '</p>';
            html += '<p><b>' + t('workflows_settings_supports') + ':</b> ' + (record.get('supports') || []).map(Ext.String.htmlEncode).join(', ') + '</p>';

            var places = record.get('places') || [];
            html += '<h3>' + t('workflows_settings_places') + '</h3><ul>';
            places.forEach(function (p) {
                var swatch = p.color ? '<span style="display:inline-block;width:10px;height:10px;background:' + Ext.String.htmlEncode(p.color) + ';margin-right:6px;border-radius:2px;"></span>' : '';
                html += '<li>' + swatch + Ext.String.htmlEncode(p.label) + ' <code>' + Ext.String.htmlEncode(p.name) + '</code></li>';
            });
            html += '</ul>';

            var transitions = record.get('transitions') || [];
            html += '<h3>' + t('workflows_settings_transitions') + '</h3><ul>';
            transitions.forEach(function (tr) {
                var froms = (tr.from || []).map(Ext.String.htmlEncode).join(', ');
                var tos = (tr.to || []).map(Ext.String.htmlEncode).join(', ');
                var line = '<b>' + Ext.String.htmlEncode(tr.label) + '</b> <code>' + Ext.String.htmlEncode(tr.name) + '</code>: ' + froms + ' → ' + tos;
                if (tr.hasAssignmentNotification) {
                    line += ' · <em>' + t('workflow_lifecycle_assignee') + ': ' + Ext.String.htmlEncode(tr.assigneeField || '') + '</em>';
                }
                html += '<li>' + line + '</li>';
            });
            html += '</ul>';
            detailBody.update(html);
        };

        this.grid = Ext.create('Ext.grid.GridPanel', {
            store: this.store,
            region: 'west',
            width: 340,
            split: true,
            columns: [
                {text: t('workflows_settings_name'), dataIndex: 'name', flex: 1},
                {text: t('workflows_settings_label'), dataIndex: 'label', flex: 1},
                {text: t('workflows_settings_places'), dataIndex: 'placeCount', width: 70},
                {text: t('workflows_settings_transitions'), dataIndex: 'transitionCount', width: 90}
            ],
            listeners: {
                selectionchange: function (sel, records) {
                    renderDetail(records[0]);
                }
            }
        });

        this.store.on('load', function (store) {
            if (store.getCount() > 0) {
                this.grid.getSelectionModel().select(0);
            }
        }.bind(this));

        this.panel = new Ext.Panel({
            id: 'catlyn_workflows_settings',
            title: t('workflows_settings'),
            border: false,
            iconCls: 'catlyn_material_icon_workflow catlyn_material_icon',
            layout: 'border',
            closable: true,
            items: [this.grid, detailBody]
        });

        var tabPanel = Ext.getCmp('catlyn_panel_tabs');
        tabPanel.add(this.panel);
        tabPanel.setActiveItem('catlyn_workflows_settings');

        this.panel.on('destroy', function () {
            catlyn.globalmanager.remove('catlyn_workflows_settings');
        });

        catlyn.layout.refresh();

        return this.panel;
    }
});

// Add a Settings-menu entry via preMenuBuild. Keeps toolbar.js untouched.
document.addEventListener(catlyn.events.preMenuBuild, function (e) {
    var user = catlyn.globalmanager.get('user');
    if (!user || !user.isAllowed || !user.isAllowed('workflow_details')) {
        return;
    }
    var menu = e.detail && e.detail.menu;
    if (!menu || !menu.settings || !menu.settings.items) {
        return;
    }
    menu.settings.items.push({
        text: t('workflows_settings'),
        iconCls: 'catlyn_material_icon_workflow catlyn_material_icon',
        itemId: 'catlyn_menu_settings_workflows',
        priority: 65,
        handler: function () {
            try {
                var panel = Ext.getCmp('catlyn_workflows_settings');
                if (panel) {
                    Ext.getCmp('catlyn_panel_tabs').setActiveItem('catlyn_workflows_settings');
                } else {
                    new catlyn.settings.workflows();
                }
            } catch (err) { console.error(err); }
        }
    });
});
