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

catlyn.registerNS("catlyn.document.editables.wysiwyg");
/**
 * @private
 */
catlyn.document.editables.wysiwyg = Class.create(catlyn.document.editable, {

    type: "wysiwyg",

    initialize: function($super, id, name, config, data, inherited) {
        $super(id, name, config, data, inherited);

        if (!data) {
            data = "";
        }
        this.data = data ?? "";

        if (config["required"]) {
            this.required = config["required"];
        }
    },

    render: function () {
        this.setupWrapper();

        this.textarea = document.createElement("div");
        this.textarea.setAttribute("contenteditable","true");

        Ext.get(this.id).appendChild(this.textarea);
        Ext.get(this.id).insertHtml("beforeEnd",'<div class="catlyn_editable_droptarget"></div>');

        this.textarea.id = this.id + "_textarea";
        this.textarea.innerHTML = this.data;

        let textareaHeight = 100;
        if (this.config.height) {
            textareaHeight = this.config.height;
        }
        if (this.config.placeholder) {
            this.textarea.setAttribute('data-placeholder', this.config["placeholder"]);
        }

        let inactiveContainerWidth = this.config.width + "px";
        if (typeof this.config.width == "string" && this.config.width.indexOf("%") >= 0) {
            inactiveContainerWidth = this.config.width;
        }

        Ext.get(this.textarea).addCls("catlyn_wysiwyg");
        Ext.get(this.textarea).applyStyles("width: " + inactiveContainerWidth  + "; min-height: " + textareaHeight
            + "px;");

        if(this.startWysiwygEditor()) {
            // register at global DnD manager
            if (typeof dndManager !== 'undefined') {
                dndManager.addDropTarget(Ext.get(this.id), this.onNodeOver.bind(this), this.onNodeDrop.bind(this));
            }
        }
    },

    startWysiwygEditor: function () {

        const initializeWysiwyg = new CustomEvent(catlyn.events.initializeWysiwyg, {
            detail: {
                config: Object.assign({}, this.config),
                context: "document"
            },
            cancelable: true
        });
        const initIsAllowed = document.dispatchEvent(initializeWysiwyg);
        if(!initIsAllowed) {
            return false;
        }

        const createWysiwyg = new CustomEvent(catlyn.events.createWysiwyg, {
            detail: {
                textarea: this.textarea,
                context: "document",
            },
            cancelable: true
        });
        const createIsAllowed = document.dispatchEvent(createWysiwyg);
        if(!createIsAllowed) {
            return false;
        }

        document.addEventListener(catlyn.events.changeWysiwyg, function (e) {
            if(this.textarea.id === e.detail.e.target.id) {
                this.setValue(e.detail.data);
            }
        }.bind(this));

        if (!parent.catlyn.wysiwyg.editors.length) {
           this.textarea.oninput = (e) => {
               this.setValue(e.target.innerHTML);
           };
        }

        return true;
    },

    onNodeDrop: function (target, dd, e, data) {
        if (!catlyn.helpers.dragAndDropValidateSingleItem(data) || !this.dndAllowed(data.records[0].data) || this.inherited) {
            return false;
        }

        const onDropWysiwyg = new CustomEvent(catlyn.events.onDropWysiwyg, {
            detail: {
                target: target,
                dd: dd,
                e: e,
                data: data,
                context: "document",
                textareaId: this.textarea.id
            }
        });

        document.dispatchEvent(onDropWysiwyg);
    },

    checkValue: function (mark) {
        const value = this.getValue();
        let textarea = Ext.get(this.textarea);

        // Sync DOM class names with ExtJs (wysiwyg-editor may have added classes in the meantime)
        textarea.setCls(textarea.dom.className);

        if (trim(strip_tags(value)).length < 1) {
            textarea.addCls("empty");
        } else {
            textarea.removeCls("empty");
        }

        if (this.required) {
            this.validateRequiredValue(value, textarea, this, mark);
        }
    },

    onNodeOver: function (target, dd, e, data) {
        if (data.records.length === 1 && this.dndAllowed(data.records[0].data) && !this.inherited) {
            return Ext.dd.DropZone.prototype.dropAllowed;
        } else {
            return Ext.dd.DropZone.prototype.dropNotAllowed;
        }
    },


    dndAllowed: function (data) {

        if (data.elementType == "document" && (data.type == "page"
            || data.type == "hardlink" || data.type == "link")) {
            return true;
        } else if (data.elementType == "asset" && data.type != "folder") {
            return true;
        } else if (data.elementType == "object" && data.type != "folder") {
            return true;
        }

        return false;
    },


    getValue: function () {
        return this.data;
    },

    setValue: function (value) {
      this.data = value;
      this.checkValue(true);
    },

    getType: function () {
        return "wysiwyg";
    }
});

