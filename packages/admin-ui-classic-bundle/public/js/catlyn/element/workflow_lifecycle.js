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

catlyn.registerNS("catlyn.element.workflowLifecycle");
/**
 * Lifecycle (transition log) panel. Shown as a tab in the data object and asset editors
 * when a workflow is configured for the element.
 */
catlyn.element.workflowLifecycle = Class.create({

    initialize: function (element, type) {
        this.element = element;
        this.type = type;
    },

    getLayout: function () {
        if (this.layout) {
            return this.layout;
        }

        this.store = Ext.create('Ext.data.Store', {
            fields: [
                'id', 'createdAt', 'workflowLabel', 'transitionName',
                'fromPlaceLabel', 'toPlaceLabel', 'userLabel',
                'assigneeLabel', 'note'
            ],
            autoLoad: false,
            proxy: {
                type: 'ajax',
                url: Routing.generate('catlyn_admin_workflow_transition_log', {
                    ctype: this.type,
                    cid: this.element.id
                }),
                reader: { type: 'json', rootProperty: 'data' }
            }
        });

        var columns = [
            {text: t("workflow_lifecycle_when"), dataIndex: 'createdAt', width: 150, sortable: false},
            {text: t("workflow_lifecycle_workflow"), dataIndex: 'workflowLabel', width: 160, sortable: false},
            {text: t("workflow_lifecycle_transition"), dataIndex: 'transitionName', width: 160, sortable: false},
            {text: t("workflow_lifecycle_from"), dataIndex: 'fromPlaceLabel', width: 140, sortable: false},
            {text: t("workflow_lifecycle_to"), dataIndex: 'toPlaceLabel', width: 140, sortable: false},
            {text: t("workflow_lifecycle_user"), dataIndex: 'userLabel', width: 120, sortable: false},
            {text: t("workflow_lifecycle_assignee"), dataIndex: 'assigneeLabel', width: 120, sortable: false},
            {text: t("workflow_lifecycle_note"), dataIndex: 'note', flex: 1, sortable: false}
        ];

        this.grid = Ext.create('Ext.grid.GridPanel', {
            store: this.store,
            region: 'center',
            columns: columns,
            columnLines: true,
            stripeRows: true,
            autoScroll: true,
            viewConfig: {
                emptyText: t("workflow_lifecycle_empty"),
                deferEmptyText: false,
                forceFit: false
            }
        });

        this.layout = Ext.create('Ext.Panel', {
            title: t('workflow_lifecycle'),
            tabConfig: { tooltip: t('workflow_lifecycle') },
            items: [this.grid],
            iconCls: 'catlyn_material_icon_workflow catlyn_material_icon',
            layout: 'border'
        });

        this.layout.on('activate', function () {
            this.store.load();
        }.bind(this));

        return this.layout;
    }
});

(function () {
    var inject = function (editor, type) {
        if (!editor || !editor.data || !editor.data.workflowManagement || editor.data.workflowManagement.hasWorkflowManagement !== true) {
            return;
        }
        if (!editor.tabbar) {
            return;
        }
        var user = catlyn.globalmanager.get('user');
        if (user && user.isAllowed && !user.isAllowed('workflow_details')) {
            return;
        }
        if (editor.workflowLifecycle) {
            return;
        }
        editor.workflowLifecycle = new catlyn.element.workflowLifecycle(editor, type);
        editor.tabbar.add(editor.workflowLifecycle.getLayout());
    };

    document.addEventListener(catlyn.events.postOpenObject, function (e) {
        inject(e.detail.object, 'object');
    });
    document.addEventListener(catlyn.events.postOpenAsset, function (e) {
        inject(e.detail.asset, 'asset');
    });
})();
