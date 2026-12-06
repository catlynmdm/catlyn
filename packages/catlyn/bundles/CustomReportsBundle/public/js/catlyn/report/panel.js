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

catlyn.registerNS("catlyn.bundle.customreports.panel");
/**
 * @private
 */
catlyn.bundle.customreports.panel = Class.create({


    initialize: function(type) {
        this.type = type;

        if (!this.type) {
            this.type = "global";
        }

        if (typeof arguments[1] == "object") {
            this.reference = arguments[1];
        }

        if (this.type == "global") {
            this.getLayout();
        }
    },

    activate: function () {
        var tabPanel = Ext.getCmp("catlyn_panel_tabs");
        tabPanel.setActiveItem("catlyn_reports");
    },

    getLayout: function () {

        var user = catlyn.globalmanager.get("user");

        if(!user.isAllowed("reports")) {
            return;
        }

        if (this.layout == null) {

            if (this.getReportCount() < 1 && this.type != "global") {
                return;
            }

            this.tree = Ext.create('Ext.tree.Panel', {
                region: "west",
                title: t("reports"),
                width: 250,
                enableDD: false,
                split: true,
                autoScroll: true,
                collapsible: true,
                rootVisible: false,
                root: {
                    id: 0
                },
                listeners: {
                    //"click": function () {
                    //    this.expand();
                    //},

                    "itemclick": this.openReport.bind(this)
                }
            });

            var rootNode = this.tree.getRootNode();

            // add report groups
            var groupNode;
            var group;
            var reportClass, reportConfig;
            var reportCount;

            for (var i = 0; i < catlyn.bundle.customreports.broker.groups.length; i++) {

                group = catlyn.bundle.customreports.broker.groups[i];

                var groupIconCls = group.iconCls ? group.iconCls : '';
                groupIconCls = groupIconCls + ' ' + groupIconCls.replace(/^catlyn_nav_icon_/, 'catlyn_icon_');

                var groupNodeConfig = {
                    text: group.name,
                    iconCls: groupIconCls,
                    leaf: false

                };
                groupNode = rootNode.createNode(groupNodeConfig);

                reportCount = 0;

                // add reports to group
                if (typeof catlyn.bundle.customreports.broker.reports[group.id] == "object") {
                    for (var r = 0; r < catlyn.bundle.customreports.broker.reports[group.id].length; r++) {
                        reportClass = catlyn.bundle.customreports.broker.reports[group.id][r]["class"];
                        try {
                            reportClass = stringToFunction(reportClass);
                            reportConfig = catlyn.bundle.customreports.broker.reports[group.id][r]["config"];
                            if (!reportConfig) {
                                reportConfig = {};
                            }

                            if (reportClass.prototype.matchType(this.type)) {

                                var iconCls = reportConfig["iconCls"] ? reportConfig["iconCls"] : reportClass.prototype.getIconCls();
                                iconCls = iconCls + ' ' + iconCls.replace(/^catlyn_nav_icon_/, 'catlyn_icon_');

                                var childConfig = {
                                    text: reportConfig["text"] ? t(reportConfig["text"]) : t(reportClass.prototype.getName()),
                                    iconCls: iconCls,
                                    leaf: true,
                                    xdata: {
                                        reportClass: reportClass,
                                        reportConfig: reportConfig
                                    }
                                };
                                groupNode.appendChild(childConfig);
                                reportCount++;
                            }
                        } catch (e) {
                            console.log(e);
                        }
                    }
                    if (reportCount > 0) {
                        this.tree.getRootNode().appendChild(groupNode);
                    }
                }
            }

            this.tree.expandAll();
            this.tree.updateLayout();

            this.reportContainer = new Ext.Panel({
                region: "center",
                layout: "fit"
            });


            var layoutConfig = {
                tabConfig: {
                    tooltip: t('reports')
                },
                border: false,
                layout: "border",
                items: [this.tree,this.reportContainer],
                iconCls: "catlyn_material_icon_reports catlyn_material_icon"
            };

            // register an id for the standalone version
            if (this.type == "global") {
                layoutConfig.id = "catlyn_reports";
                layoutConfig.closable = true;
                layoutConfig["title"] = t('reports');
                layoutConfig["iconCls"] = 'catlyn_icon_reports';
            }

            this.layout = new Ext.Panel(layoutConfig);

            // add panel to tabbar in standalone mode
            if (this.type == "global") {
                var tabPanel = Ext.getCmp("catlyn_panel_tabs");
                tabPanel.add(this.layout);
                tabPanel.setActiveItem("catlyn_reports");

                this.layout.on("destroy", function () {
                    catlyn.globalmanager.remove("reports");
                }.bind(this));

                catlyn.layout.refresh();
            }
        }

        return this.layout;
    },

    openReportViaToolbar: function (reportClass, reportConfig) {

        try {
            reportClass = stringToFunction(reportClass);

            var report = new reportClass(this, this.type, null, reportConfig);

            var store = this.tree.getStore();
            var record = store.findRecord('text', reportConfig.name);
            if (record) {
                var selModel = this.tree.getSelectionModel();
                selModel.select(record);
            }
        } catch (e) {
            console.log(e);
        }
    },

    openReport: function (tree, record, item, index, e, eOpts ) {
        record.expand();

        var data = record.data;
        if (data.leaf) {
            var reportConfig = data.xdata.reportConfig;
            var reportClass = data.xdata.reportClass;
            var report = new reportClass(this, this.type, this.reference, reportConfig);
        }
    },

    addReport: function (report) {
        this.reportContainer.removeAll();
        this.reportContainer.add(report);
        this.reportContainer.updateLayout();
    },

    getReportCount: function () {
        var group;
        var reportCount = 0;
        var reportClass;

        for (var i = 0; i < catlyn.bundle.customreports.broker.groups.length; i++) {

            group = catlyn.bundle.customreports.broker.groups[i];
            // add reports to group
            if (typeof catlyn.bundle.customreports.broker.reports[group.id] == "object") {
                for (var r = 0; r < catlyn.bundle.customreports.broker.reports[group.id].length; r++) {
                    reportClass = catlyn.bundle.customreports.broker.reports[group.id][r]["class"];
                    try {
                        reportClass = stringToFunction(reportClass);
                        if (reportClass.prototype.matchType(this.type)) {
                            reportCount++;
                        }
                    } catch (e) {
                        console.log(e);
                    }
                }
            }
        }
        return reportCount;
    }
});
