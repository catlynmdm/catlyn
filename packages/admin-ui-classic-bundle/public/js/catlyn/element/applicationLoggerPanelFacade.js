catlyn.registerNS('catlyn.element.applicationLoggerPanelFacade');

catlyn.element.applicationLoggerPanelFacade = new Class.create({
    name: 'applicationLoggerPanelImplementationFactory',
    className: null,

    initialize: function () {
        if(!catlyn.globalmanager.get(this.name)) {
            catlyn.globalmanager.add(this.name, this);
        }
    },

    getRegistry: function () {
        return catlyn.globalmanager.get(this.name);
    },

    getImplementation: function () {
        return this.getRegistry().className
    },

    hasImplementation: function () {
        return this.getImplementation() !== null;
    },

    registerImplementation: function (className) {
        this.getRegistry().className = className;
    },

    getNewLoggerInstance: function (config) {
        if(this.hasImplementation()){
            //call implementation
            try {
                appLoggerClass = stringToFunction(this.className);
                return new appLoggerClass(config);
            }
            catch (e) {
                console.log(e);
            }
        }
    }
});

const applicationLoggerPanelFacade = new catlyn.element.applicationLoggerPanelFacade();