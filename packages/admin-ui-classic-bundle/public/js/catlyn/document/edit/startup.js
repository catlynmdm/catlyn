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

/**
 * @private
 */

// debug
if (!console) {
    if (!parent.console) {
        var console = {
            log: function (v) {
            }
        };
    }
    else {
        console = parent.console;
    }
}

// some globals
/**
 * @private
 * @internal
 */
var editWindow;

/**
 * @private
 * @internal
 */
var editableManager = new catlyn.document.editables.manager();

/**
 * @private
 * @internal
 */
var dndManager;


if (typeof catlyn == "object") {
    catlyn.registerNS("catlyn.globalmanager");
    catlyn.registerNS("catlyn.helpers");
    catlyn.registerNS("catlyn.treenodelocator");
    catlyn.registerNS("catlyn.events");

    catlyn.globalmanager = parent.catlyn.globalmanager;
    catlyn.helpers = parent.catlyn.helpers;
    catlyn.settings = parent.catlyn.settings;
    catlyn.treenodelocator = parent.catlyn.treenodelocator;
    catlyn.events = parent.catlyn.events;
}

if (catlyn_document_id) {
    editWindow = catlyn.globalmanager.get("document_" + catlyn_document_id).edit;
    editWindow.reloadInProgress = false;
    editWindow.frame = window;

    window.onbeforeunload = editWindow.iframeOnbeforeunload.bind(editWindow);
}

// overwrite default z-index of windows
Ext.WindowManager.zseed = 10020;


Ext.Ajax.setDisableCaching(true);
Ext.Ajax.setTimeout(900000);
Ext.Ajax.setMethod("GET");
Ext.Ajax.setDefaultHeaders({
    'X-catlyn-csrf-token': parent.catlyn.settings["csrfToken"],
    'X-catlyn-extjs-version-major': Ext.getVersion().getMajor(),
    'X-catlyn-extjs-version-minor': Ext.getVersion().getMinor()
});

Ext.Loader.setConfig({
    enabled: true
});

Ext.Loader.setPath('Ext.ux', '/bundles/catlynadmin/extjs/ext-ux/src/classic/src');

Ext.require([
    'Ext.dom.Element',
    'Ext.ux.form.MultiSelect'
]);

Ext.override(Ext.tip.ToolTip, {
    showDelay: 1700,
    hideDelay: 0,
    trackMouse: false,
});

Ext.onReady(function () {
    var body = Ext.getBody();

    // causes styling issues, we don't need this anyway
    body.removeCls("x-body");

    try {
        // init cross frame drag & drop handler
        dndManager = new catlyn.document.edit.dnd(parent.Ext, Ext.getBody(),
            parent.Ext.get('document_iframe_' + window.editWindow.document.id));
    } catch (e) {
        console.log(e);
    }

    body.on("click", function () {
        parent.Ext.menu.MenuMgr.hideAll();
        editWindow.toggleTagHighlighting(false);
    });

    Ext.QuickTips.init();
    Ext.MessageBox.minPromptWidth = 500;

    if (typeof Ext == "object" && typeof catlyn == "object") {

        // check for duplicate editables
        var editableHtmlEls = {};
        document.querySelectorAll('.catlyn_editable').forEach(editableEl => {
            if(editableHtmlEls[editableEl.id] && editableEl.dataset.name) {
                let message = "Duplicate editable name: " + editableEl.dataset.name;
                catlyn.helpers.showNotification("ERROR", message, "error");
                throw message;
            }
            editableHtmlEls[editableEl.id] = true;
        });

        // initialize editables
        editableDefinitions.forEach(editableDef => {
            editableManager.addByDefinition(editableDef);
        });

        if (editWindow.lastScrollposition) {
            if(typeof editWindow.lastScrollposition === 'string') {
                var scrollToEl = document.querySelector(editWindow.lastScrollposition);
                if(scrollToEl) {
                    scrollToEl.scrollIntoView();
                }
            } else if (editWindow.lastScrollposition.top > 100) {
                window.scrollTo(editWindow.lastScrollposition.left, editWindow.lastScrollposition.top);
            }
            editWindow.lastScrollposition = null;
        }

        editableManager.setInitialized(true);

        // add lazyload styles
        // this is necessary, because otherwise ext will overwrite many default styles (reset.css)
        // and then the style detection of eg. input, textarea editable isn't accurate anymore
        Ext.each(Ext.query("link[type='catlyn-lazyload-style']"), function (item) {
            item.setAttribute("type", "text/css");
            item.setAttribute("rel", "stylesheet");
        });

        // register the global key bindings
        catlyn.helpers.registerKeyBindings(document, Ext);


        // add contextmenu note in help tool-tips
        var editablesForTooltip = Ext.query(".catlyn_editable");
        for (var e=0; e<editablesForTooltip.length; e++) {
            let tmpEl = Ext.get(editablesForTooltip[e]);

            if (!tmpEl) {
                continue;
            }

            if (tmpEl.hasCls("catlyn_editable_inc")
                || tmpEl.hasCls("catlyn_editable_href")
                || tmpEl.hasCls("catlyn_editable_image")
                || tmpEl.hasCls("catlyn_editable_renderlet")
                || tmpEl.hasCls("catlyn_editable_snippet")
            ) {
                new Ext.ToolTip({
                    target: tmpEl,
                    hideDelay: 0,
                    trackMouse: false,
                    html: t("click_right_for_more_options")
                });
            }
        }

        // add contextmenu menu to elements included by $this->inc();
        var incElements = Ext.query(".catlyn_editable_inc");
        var tmpIncEl;
        for (var q=0; q<incElements.length; q++) {
            tmpIncEl = Ext.get(incElements[q]);
            if(tmpIncEl) {
                if(tmpIncEl.getAttribute("catlyn_id") && tmpIncEl.getAttribute("catlyn_type")) {
                    tmpIncEl.on("contextmenu", function (e) {

                        var menu = new Ext.menu.Menu();
                        menu.add(new Ext.menu.Item({
                            text: t('open'),
                            iconCls: "catlyn_icon_open",
                            handler: function (item) {
                                item.parentMenu.destroy();
                                catlyn.helpers.openDocument(this.getAttribute("catlyn_id"),
                                    this.getAttribute("catlyn_type"));
                            }.bind(this)
                        }));

                        menu.showAt(e.getXY());

                        e.stopEvent();
                    });
                }
            }
        }

    }

    // put a mask over all iframe, because they would break the dnd functionality
    editWindow.maskFrames();

    // enable the edit tab again
    if (typeof editWindow.loadMask != 'undefined') {
        editWindow.loadMask.hide();
    }
});
