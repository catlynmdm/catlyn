catlyn.registerNS("catlyn.bundle.applicationlogger.startup");

catlyn.bundle.applicationlogger.startup = Class.create({

    initialize: function () {
        document.addEventListener(catlyn.events.preRegisterKeyBindings, this.registerKeyBinding.bind(this));
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
        document.addEventListener(catlyn.events.catlynReady, this.catlynReady.bind(this));
    },

    catlynReady: function () {
        this.registerApplicationLoggerPanel();
    },

    registerApplicationLoggerPanel: function () {
        this.applicationLoggerPanel = catlyn.globalmanager.get('applicationLoggerPanelImplementationFactory');

        this.applicationLoggerPanel.registerImplementation(catlyn.bundle.applicationlogger.log.admin);
    },

    preMenuBuild: function (e) {
        const user = catlyn.globalmanager.get('user');
        const perspectiveCfg = catlyn.globalmanager.get("perspective");
        let menu = e.detail.menu;

        if (user.isAllowed("application_logging")&& perspectiveCfg.inToolbar("extras.applicationlog")) {
            menu.extras.items.push({
                text: t("log_applicationlog"),
                iconCls: "catlyn_nav_icon_log_admin",
                itemId: 'catlyn_menu_extras_application_log',
                handler: this.logAdmin
            });
        }
    },

    logAdmin: function () {
        try {
            catlyn.globalmanager.get("catlyn_applicationlog_admin").activate();
        }
        catch (e) {
            catlyn.globalmanager.add("catlyn_applicationlog_admin", new catlyn.bundle.applicationlogger.log.admin());
        }
    },

    registerKeyBinding: function(e) {
        const user = catlyn.globalmanager.get('user');
        if (user.isAllowed("application_logging")) {
            catlyn.helpers.keyBindingMapping.applicationLogger = function() {
                applicationLogger.logAdmin();
            }
        }
    }
})

const applicationLogger = new catlyn.bundle.applicationlogger.startup();