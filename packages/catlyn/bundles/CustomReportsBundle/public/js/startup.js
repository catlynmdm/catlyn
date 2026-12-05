catlyn.registerNS("catlyn.bundle.customreports.startup");


catlyn.bundle.customreports.startup = Class.create({
    initialize: function () {
        document.addEventListener(catlyn.events.preRegisterKeyBindings, this.registerKeyBinding.bind(this));
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
        document.addEventListener(catlyn.events.catlynReady, this.catlynReady.bind(this));
    },

    catlynReady: function () {
        this.registerCustomReportsPanel();
    },

    registerCustomReportsPanel: function () {
        this.customReportsPanel = catlyn.globalmanager.get('customReportsPanelImplementationFactory');

        this.customReportsPanel.registerImplementation(catlyn.bundle.customreports.panel);
    },

    preMenuBuild: function (e) {
        let menu = e.detail.menu;
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");

        if(menu.marketing) {
            if (user.isAllowed("reports") && perspectiveCfg.inToolbar("marketing.reports")) {
                menu.marketing.items.push({
                    text: t("reports"),
                    priority: 5,
                    iconCls: "catlyn_nav_icon_reports",
                    itemId: 'catlyn_menu_marketing_reports',
                    handler: this.showReports.bind(this, null)
                });
            }

            if (user.isAllowed("reports_config") && perspectiveCfg.inToolbar("settings.customReports")) {
                menu.marketing.items.push({
                    text: t("custom_reports"),
                    priority: 6,
                    iconCls: "catlyn_nav_icon_reports",
                    itemId: 'catlyn_menu_marketing_custom_reports',
                    handler: this.showCustomReports
                });
            }
        }
    },

    showCustomReports: function () {
        try {
            catlyn.globalmanager.get("custom_reports_settings").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("custom_reports_settings", new catlyn.bundle.customreports.custom.settings());
        }
    },

    showReports: function (reportClass, reportConfig) {
        try {
            catlyn.globalmanager.get("reports").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("reports", this.customReportsPanel.getNewReportInstance());
        }

        // this is for generated/configured reports like the SQL Report
        try {
            if(reportClass) {
                catlyn.globalmanager.get("reports").openReportViaToolbar(reportClass, reportConfig);
            }
        } catch (e) {
            console.log(e);
        }
    },

    registerKeyBinding: function(e) {
        const user = catlyn.globalmanager.get('user');
        if (user.isAllowed("reports_config")) {
            catlyn.helpers.keyBindingMapping.customReports = function() {
                customreports.showCustomReports();
            }
        }
        if (user.isAllowed("reports")) {
            catlyn.helpers.keyBindingMapping.reports = function() {
                customreports.showReports();
            }
        }
    }
})

const customreports = new catlyn.bundle.customreports.startup();