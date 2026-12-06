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

catlyn.registerNS("catlyn.notification.helper.x");

/**
 * @private
 */
catlyn.notification.helper.updateCount = function (count) {

    var currentValue = Ext.get("notification_value").getHtml();
    if(currentValue > count) {
        return;
    }

    if (count > 0) {
        Ext.get("notification_value").show();
        Ext.fly('notification_value').update(count);
    } else {
        Ext.get("notification_value").hide();
    }
};

/**
 * @private
 */
catlyn.notification.helper.incrementCount = function () {
    var value = Ext.get("notification_value").getHtml();
    if(value) {
        value++;
    } else {
        value = 1;
    }

    catlyn.notification.helper.updateCount(value);
};

/**
 * @private
 */
catlyn.notification.helper.showNotifications = function (notifications) {
    for (var i = 0; i < notifications.length; i++) {
        var row = notifications[i];
        var tools = [];
        tools.push({
            type: 'save',
            tooltip: t('mark_as_read'),
            handler: (function (row) {
                return function () {
                    this.up('window').close();
                    catlyn.notification.helper.markAsRead(row.id);
                }
            }(row))
        });
        if (row.linkedElementId) {
            tools.push({
                type: 'right',
                tooltip: t('open_linked_element'),
                handler: (function (row) {
                    return function () {
                        this.up('window').close();
                        catlyn.notification.helper.openLinkedElement(row);
                    }
                }(row))
            });
        }
        tools.push({
            type: 'maximize',
            tooltip: t('open'),
            handler: (function (row) {
                return function () {
                    this.up('window').close();
                    catlyn.notification.helper.openDetails(row.id);
                }
            }(row))
        });
        var notification = Ext.create('Ext.window.Toast', {
            iconCls: 'catlyn_icon_' + row.type,
            title: Ext.util.Format.htmlEncode(row.title),
            html: Ext.util.Format.htmlEncode(row.message),
            autoShow: true,
            width: 400,
            height: 150,
            closable: true,
            autoClose: false,
            tools: tools,
            align: "br"
        });
        notification.show();
    }
};

/**
 * @private
 */
catlyn.notification.helper.markAsRead = function (id, callback) {
    Ext.Ajax.request({
        url: Routing.generate('catlyn_admin_notification_markasread', {id: id}),
        method: 'PUT',
        success: function (response) {
            if (callback) {
                callback();
            }
        }
    });
};

/**
 * @private
 */
catlyn.notification.helper.openLinkedElement = function (row) {
    if ('document' == row['linkedElementType']) {
        catlyn.helpers.openElement(row['linkedElementId'], 'document');
    } else if ('asset' == row['linkedElementType']) {
        catlyn.helpers.openElement(row['linkedElementId'], 'asset');
    } else if ('object' == row['linkedElementType']) {
        catlyn.helpers.openElement(row['linkedElementId'], 'object');
    }
};

/**
 * @private
 */
catlyn.notification.helper.openDetails = function (id, callback) {
    Ext.Ajax.request({
        url: Routing.generate('catlyn_admin_notification_find', {id: id}),
        success: function (response) {
            response = Ext.decode(response.responseText);
            if (!response.success) {
                Ext.MessageBox.alert(t("error"), t("element_not_found"));
                return;
            }
            catlyn.notification.helper.openDetailsWindow(
                response.data.id,
                response.data.title,
                response.data.message,
                response.data.type,
                callback
            );
        }
    });
};

/**
 * @private
 */
catlyn.notification.helper.openDetailsWindow = function (id, title, message, type, callback) {
    var notification = new Ext.Window({
        modal: true,
        iconCls: 'catlyn_icon_' + type,
        title: Ext.util.Format.htmlEncode(title),
        html: Ext.util.Format.htmlEncode(message),
        autoShow: true,
        width: 700,
        height: 350,
        scrollable: true,
        closable: true,
        maximizable: true,
        bodyPadding: "10px",
        autoClose: false,
        listeners: {
            afterrender: function () {
                catlyn.notification.helper.markAsRead(id, callback);
            }
        }
    });
    notification.show(document);
    notification.focus();
};

/**
 * @private
 */
catlyn.notification.helper.delete = function (id, callback) {
    Ext.Ajax.request({
        url: Routing.generate('catlyn_admin_notification_delete', {id: id}),
        method: 'DELETE',
        success: function (response) {
            if (callback) {
                callback();
            }
        }
    });
};

/**
 * @private
 */
catlyn.notification.helper.deleteAll = function (callback) {
    Ext.Ajax.request({
        url: Routing.generate('catlyn_admin_notification_deleteall'),
        method: 'DELETE',
        success: function (response) {
            if (callback) {
                callback();
            }
        }
    });
};

/**
 * @private
 */
catlyn.notification.helper.setLastUpdateTimestamp = function () {
    this.lastUpdateTimestamp = parseInt(new Date().getTime() / 1000, 10);
};
catlyn.notification.helper.setLastUpdateTimestamp();

/**
 * @private
 */
catlyn.notification.helper.updateFromServer = function () {
    var user = catlyn.globalmanager.get("user");
    if (!document.hidden && user.isAllowed("notifications")) {
        Ext.Ajax.request({
            url: Routing.generate('catlyn_admin_notification_findlastunread'),
            params: {
                lastUpdate: this.lastUpdateTimestamp
            },
            success: function (response) {
                var data = Ext.decode(response.responseText);
                catlyn.notification.helper.updateCount(data.unread);
                catlyn.notification.helper.showNotifications(data.data);
            }
        });

        catlyn.notification.helper.setLastUpdateTimestamp();
    }
};
