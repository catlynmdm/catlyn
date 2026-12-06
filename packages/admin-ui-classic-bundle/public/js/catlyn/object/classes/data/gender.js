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

catlyn.registerNS("catlyn.object.classes.data.gender");
/**
 * @private
 */
catlyn.object.classes.data.gender = Class.create(catlyn.object.classes.data.data, {

    type: "gender",
    /**
     * define where this datatype is allowed
     */
    allowIn: {
        object: true,
        objectbrick: true,
        fieldcollection: true,
        localizedfield: false,
        classificationstore : false,
        block: true,
        encryptedField: true
    },

    initialize: function (treeNode, initData) {
        this.type = "gender";

        if(!initData["name"]) {
            initData = {
                title: t("gender")
            };
        }

        initData.fieldtype = "gender";
        initData.datatype = "data";
        initData.name = "gender";
        treeNode.set("text", "gender");

        this.initData(initData);

        this.treeNode = treeNode;
    },

    getTypeName: function () {
        return t("gender");
    },

    getGroup: function () {
        return "crm";
    },

    getIconClass: function () {
        return "catlyn_icon_gender";
    },

    getLayout: function ($super) {

        $super();

        let nameField = this.layout.getComponent("standardSettings").getComponent("name");
        nameField.disable();

        if(this.mandatoryCheckbox.checked != true) {
            this.mandatoryCheckbox.disable();
        }

        this.mandatoryCheckbox.on('change', function (checkbox) {
            if(checkbox.checked != true) {
                checkbox.disable();
            }
        });

        this.specificPanel.removeAll();
        return this.layout;
    }
});
