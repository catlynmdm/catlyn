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

catlyn.registerNS('catlyn.object.classes.data.quantityValueRange');
/**
 * @private
 */
catlyn.object.classes.data.quantityValueRange = Class.create(catlyn.object.classes.data.data, {
    type: 'quantityValueRange',

    /**
     * define where this datatype is allowed
     */
    allowIn: {
        object: true,
        objectbrick: true,
        fieldcollection: true,
        localizedfield: true,
        classificationstore: true,
        block: true,
    },

    initialize: function (treeNode, initData) {
        this.type = 'quantityValueRange';
        this.initData(initData);
        this.treeNode = treeNode;
        this.store = catlyn.helpers.quantityValue.getClassDefinitionStore();
    },

    getTypeName: function () {
        return t('quantityValueRange_field');
    },

    getGroup: function () {
        return 'numeric';
    },

    getIconClass: function () {
        return 'catlyn_icon_quantityValueRange';
    },

    getLayout: function ($super) {
        $super();

        this.specificPanel.removeAll();
        this.specificPanel.add([
            {
                xtype: 'textfield',
                name: 'width',
                fieldLabel: t('width'),
                value: this.datax.width,
            },
            {
                xtype: 'textfield',
                fieldLabel: t('unit_width'),
                name: 'unitWidth',
                value: this.datax.unitWidth,
            },
            {
                xtype: 'displayfield',
                hideLabel: true,
                value: t('width_explanation'),
            },
            {
                xtype: 'numberfield',
                fieldLabel: t('decimal_precision'),
                name: 'decimalPrecision',
                maxValue: 65,
                value: this.datax.decimalPrecision,
            },
            {
                xtype: 'combobox',
                name: 'defaultUnit',
                fieldLabel: t('default_unit'),
                triggerAction: 'all',
                editable: true,
                typeAhead: true,
                selectOnFocus: true,
                store: this.store,
                value: this.datax.defaultUnit,
                displayField: 'abbreviation',
                valueField: 'id',
                width: 275,
            },
            {
                xtype: 'multiselect',
                name: 'validUnits',
                fieldLabel: t('valid_quantityValue_units'),
                queryDelay: 0,
                triggerAction: 'all',
                resizable: false,
                width: 600,
                typeAhead: true,
                value: this.datax.validUnits,
                store: this.store,
                displayField: 'abbreviation',
                valueField: 'id',
            },
            {
                xtype: 'checkbox',
                name: 'autoConvert',
                fieldLabel: t('auto_convert'),
                checked: this.datax.autoConvert,
            },
        ]);

        return this.layout;
    },

    applySpecialData: function(source) {
        if (!source.datax) {
            return;
        }

        if (!this.datax) {
            this.datax =  {};
        }

        Ext.apply(this.datax, {
            width: source.datax.width,
            unitWidth: source.datax.unitWidth,
            decimalPrecision: source.datax.decimalPrecision,
            defaultUnit: source.datax.defaultUnit,
            validUnits : source.datax.validUnits,
            autoConvert: source.datax.autoConvert,
        });
    },
});
