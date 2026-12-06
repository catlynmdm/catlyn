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

catlyn.registerNS("catlyn.document.email");
/**
 * @private
 */
catlyn.document.email = Class.create(catlyn.document.page_snippet, {

    initialize: function(id, options) {

        this.options = options;
        this.id = intval(id);
        this.setType("email");
        this.addLoadingPanel();

        const preOpenDocument = new CustomEvent(catlyn.events.preOpenDocument, {
            detail: {
                document: this,
                type: this.getType()
            },
            cancelable: true
        });

        const isAllowed = document.dispatchEvent(preOpenDocument);
        if (!isAllowed) {
            this.removeLoadingPanel();
            return;
        }

        this.getData();
    },

    init: function () {

        this.edit = new catlyn.document.edit(this);

        var user = catlyn.globalmanager.get("user");
        if (user.isAllowed("emails")) {
            this.logs = new catlyn.settings.email.log(this);
        }

        if (this.isAllowed("settings")) {
            this.settings = new catlyn.document.emails.settings(this);
            this.scheduler = new catlyn.element.scheduler(this, "document");
        }

        if (user.isAllowed("notes_events")) {
            this.notes = new catlyn.element.notes(this, "document");
        }

        if (this.isAllowed("properties")) {
            this.properties = new catlyn.document.properties(this, "document");
        }
        if (this.isAllowed("versions")) {
            this.versions = new catlyn.document.versions(this);
        }
        if (catlyn.settings.dependency) {
            this.dependencies = new catlyn.element.dependencies(this, "document");
        }

        this.preview = new catlyn.document.pages.preview(this);
        if(catlyn.globalmanager.get('customReportsPanelImplementationFactory').hasImplementation()) {
            this.reports = catlyn.globalmanager.get('customReportsPanelImplementationFactory').getNewReportInstance("document_snippet");
        }
        this.tagAssignment = new catlyn.element.tag.assignment(this, "document");
        this.workflows = new catlyn.element.workflows(this, "document");
    },

    getTabPanel: function () {
        var user = catlyn.globalmanager.get("user");

        var items = [];
        items.push(this.edit.getLayout());
        items.push(this.preview.getLayout());
        if (this.isAllowed("settings")) {
            items.push(this.settings.getLayout());
        }

        if (user.isAllowed("emails")) {
            items.push(this.logs.getLayout());
        }

        if (this.isAllowed("properties")) {
            items.push(this.properties.getLayout());
        }
        if (this.isAllowed("versions")) {
            items.push(this.versions.getLayout());
        }

        if (typeof this.dependencies !== "undefined") {
            items.push(this.dependencies.getLayout());
        }

        if(this.reports) {
            var reportLayout = this.reports.getLayout();
            if (reportLayout) {
                items.push(reportLayout);
            }
        }

        if (user.isAllowed("notes_events")) {
            items.push(this.notes.getLayout());
        }

        if (user.isAllowed("tags_assignment")) {
            items.push(this.tagAssignment.getLayout());
        }

        if (user.isAllowed("workflow_details") && this.data.workflowManagement && this.data.workflowManagement.hasWorkflowManagement === true) {
            items.push(this.workflows.getLayout());
        }

        this.tabbar = catlyn.helpers.getTabBar({items: items});
        return this.tabbar;
    },

    getSaveData : function (only) {

        var parameters = {};
        parameters.id = this.id;

        // get only scheduled tasks
        if (only == "scheduler") {
            try {
                parameters.scheduler = Ext.encode(this.scheduler.getValues());
                return parameters;
            }
            catch (e) {
                console.log("scheduler not available");
                return;
            }
        }


        // save all data allowed
        if (this.isAllowed("properties")) {
            // properties
            try {
                parameters.properties = Ext.encode(this.properties.getValues());
            }
            catch (e2) {
                //console.log(e2);
            }
        }

        if (this.isAllowed("settings")) {
            // settings
            try {
                parameters.settings = Ext.encode(this.settings.getValues());
            }
            catch (e3) {
                //console.log(e3);
            }

            // scheduler
            try {
                parameters.scheduler = Ext.encode(this.scheduler.getValues());
            }
            catch (e4) {
                //console.log(e4);
            }
        }

        // data
        try {
            parameters.data = Ext.encode(this.edit.getValues());
        }
        catch (e5) {
            //console.log(e5);
        }

        return parameters;
    },

    getLayoutToolbar : function ($super) {
        $super();

        const config = {
            text: t('send_test_email'),
            iconCls: "catlyn_material_icon_email catlyn_material_icon",
            scale: "medium",
            handler: function() {
                catlyn.helpers.sendTestEmail(
                    this.settings.document.data['from'] ?? catlyn.settings.mailDefaultAddress,
                    this.settings.document.data['to'],
                    this.settings.document.data['subject'],
                    'document', 
                    this.settings.document.data['path'] + this.settings.document.data['key'], 
                    null
                );
            }.bind(this)
        }

        if (catlyn.helpers.checkIfNewHeadbarLayoutIsEnabled()) {
            const submenu = this.toolbar.query('[cls*=catlyn_headbar_submenu]')[0];
            submenu.menu.add(config);
        } else {
            this.toolbar.add(
                new Ext.Button(config)
            );
        }

        return this.toolbar;
    }

});

