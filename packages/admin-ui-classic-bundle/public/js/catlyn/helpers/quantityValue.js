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
 *
 * some global helper functions
 */
catlyn.registerNS("catlyn.helpers.quantityValue.x");

catlyn.helpers.quantityValue.storeLoaded = false;
catlyn.helpers.quantityValue.store = null;

catlyn.helpers.quantityValue.initUnitStore = function(callback, filters, data) {
    if (data && data.unit && catlyn.helpers.quantityValue.storeLoaded) {
        let rec = catlyn.helpers.quantityValue.store.getById(data.unit);
        if (rec == null) {
            catlyn.helpers.quantityValue.storeLoaded = false;
            catlyn.helpers.quantityValue.store = null;
        }
    }


    if (!catlyn.helpers.quantityValue.storeLoaded) {
        var newListener = function () {
            catlyn.helpers.quantityValue.storeLoaded = true;
            catlyn.helpers.quantityValue.storeLoading = false;
            catlyn.helpers.quantityValue.getData(callback, filters);
        }.bind(this);

        if (!catlyn.helpers.quantityValue.store) {
            catlyn.helpers.quantityValue.store = new Ext.data.JsonStore({
                autoLoad: true,
                proxy: {
                    type: 'ajax',
                    url: Routing.generate('catlyn_admin_dataobject_quantityvalue_unitlist'),
                    reader: {
                        type: 'json',
                        rootProperty: 'data'
                    },
                    writer: {
                        type: 'json'
                    }
                },
                fields: ['id', 'abbreviation'],
                listeners: {
                    load: newListener
                }
            });
        } else {
            catlyn.helpers.quantityValue.store.addListener("load", newListener);
        }

    } else {
        catlyn.helpers.quantityValue.getData(callback, filters);
    }

}

catlyn.helpers.quantityValue.getData = function(callback, filterArray) {
    if(callback) {
        catlyn.helpers.quantityValue.store.clearFilter();
        //var filterArray = filters.split(',');

        var data = [];
        if (filterArray) {
            for (var i = 0; i < filterArray.length; i++) {
                var rec = catlyn.helpers.quantityValue.store.getById(filterArray[i]);
                if (rec) {
                    data.push(rec.data);
                }
            }
        }
        callback({data: data});
    }
}

catlyn.helpers.quantityValue.classDefinitionStore = null;
catlyn.helpers.quantityValue.getClassDefinitionStore = function() {
    if(!catlyn.helpers.quantityValue.classDefinitionStore) {
        catlyn.helpers.quantityValue.classDefinitionStore = new Ext.data.JsonStore({
            //autoDestroy: true,
            autoLoad: true,
            proxy: {
                type: 'ajax',
                url: Routing.generate('catlyn_admin_dataobject_quantityvalue_unitlist'),
                reader: {
                    type: 'json',
                    rootProperty: 'data'
                }
            },
            fields: ['id', 'abbreviation']
        });
    }
    return catlyn.helpers.quantityValue.classDefinitionStore;
}
