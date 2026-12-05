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

catlyn.registerNS("catlyn.asset.audio");
/**
 * @private
 */
catlyn.asset.audio = Class.create(catlyn.asset.asset, {

    initialize: function(id, options) {

        this.options = options;
        this.id = intval(id);
        this.setType("audio");
        this.addLoadingPanel();

        const preOpenAssetAudio = new CustomEvent(catlyn.events.preOpenAsset, {
            detail: {
                object: this,
                type: "audio"
            },
            cancelable: true
        });

        const isAllowed = document.dispatchEvent(preOpenAssetAudio);
        if (!isAllowed) {
            this.removeLoadingPanel();
            return;
        }

        var user = catlyn.globalmanager.get("user");

        this.properties = new catlyn.element.properties(this, "asset");
        this.versions = new catlyn.asset.versions(this);
        this.scheduler = new catlyn.element.scheduler(this, "asset");

        if (catlyn.settings.dependency) {
            this.dependencies = new catlyn.element.dependencies(this, "asset");
        }

        if (user.isAllowed("notes_events")) {
            this.notes = new catlyn.element.notes(this, "asset");
        }

        this.tagAssignment = new catlyn.element.tag.assignment(this, "asset");
        this.metadata = new catlyn.asset.metadata.editor(this);
        this.workflows = new catlyn.element.workflows(this, "asset");

        this.getData();
    },

    getTabPanel: function () {

        var items = [];
        var user = catlyn.globalmanager.get("user");

        items.push(this.getEditPanel());

        if (this.isAllowed("view") || this.isAllowed("publish")) {
            items.push(this.metadata.getLayout());
        }
        if (this.isAllowed("properties")) {
            items.push(this.properties.getLayout());
        }

        if (this.isAllowed("versions")) {
            items.push(this.versions.getLayout());
        }
        if (this.isAllowed("settings")) {
            items.push(this.scheduler.getLayout());
        }

        if (typeof this.dependencies !== "undefined") {
            items.push(this.dependencies.getLayout());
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

    getEditPanel: function () {
        if (!this.editPanel) {
            let html = t('preview_not_available');

            if (document.createElement('audio').canPlayType(this.data.mimetype)) {
                html = '<audio controls><source src="' + this.data.path + this.data.filename + '" type="' + this.data.mimetype + '"></audio>';
            }

            this.editPanel = new Ext.Panel({
                title: t("preview"),
                html: html,
                bodyCls: "catlyn_panel_body_centered",
                iconCls: "catlyn_material_icon_devices catlyn_material_icon"
            });
        }

        return this.editPanel;
    }
});

