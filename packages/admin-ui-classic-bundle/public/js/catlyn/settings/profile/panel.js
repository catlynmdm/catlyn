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

catlyn.registerNS("catlyn.settings.profile.panel");
/**
 * @private
 */
catlyn.settings.profile.panel = Class.create({

    initialize: function () {

        this.getTabPanel();
    },

    getTabPanel: function () {

        if (!this.panel) {
            this.panel = new Ext.Panel({
                id: "my_profile",
                title: t("my_profile"),
                iconCls: "catlyn_icon_user",
                border: false,
                closable: true,
                layout: "fit",
                bodyStyle: "padding: 10px;",
                items: [this.getEditPanel()]
            });

            var tabPanel = Ext.getCmp("catlyn_panel_tabs");
            tabPanel.add(this.panel);
            tabPanel.setActiveItem("my_profile");

            this.panel.on("destroy", function () {
                catlyn.globalmanager.remove("profile");
            }.bind(this));


            catlyn.layout.refresh();

        }

        return this.panel;
    },

    getEditPanel: function () {
        this.forceReloadOnSave = false;
        this.currentUser = catlyn.currentuser;

        var passwordCheck = function (el) {
            if (catlyn.helpers.isValidPassword(el.getValue())) {
                el.getEl().addCls("password_valid");
                el.getEl().removeCls("password_invalid");
                passwordHint.hide();
            } else {
                el.getEl().addCls("password_invalid");
                el.getEl().removeCls("password_valid");
                passwordHint.show();
            }
        };

        var generalItems = [],
            baseItems = [];

        baseItems.push({
            xtype: "textfield",
            fieldLabel: t("firstname"),
            name: "firstname",
            value: this.currentUser.firstname,
            width: 400
        });

        baseItems.push({
            xtype: "textfield",
            fieldLabel: t("lastname"),
            name: "lastname",
            value: this.currentUser.lastname,
            width: 400
        });

        baseItems.push({
            xtype: "textfield",
            fieldLabel: t("email"),
            name: "email",
            value: this.currentUser.email,
            width: 400
        });

        baseItems.push({
            xtype: 'combo',
            fieldLabel: t('language'),
            typeAhead: true,
            value: this.currentUser.language,
            mode: 'local',
            name: "language",
            listWidth: 100,
            store: catlyn.globalmanager.get("catlynlanguages"),
            displayField: 'display',
            valueField: 'language',
            forceSelection: true,
            triggerAction: 'all',
            hiddenName: 'language',
            listeners: {
                change: function () {
                    this.forceReloadOnSave = true;
                }.bind(this),
                select: function () {
                    this.forceReloadOnSave = true;
                }.bind(this)
            }
        });

        const validLocales = [
            ['', '(system)']
        ];
        const allLocales = this.currentUser.validLocales ?? [];
        // Rely on supportedLocalesOf to exclude any non-supported locales
        Intl.DateTimeFormat.supportedLocalesOf(Object.keys(allLocales), {localeMatcher: "lookup"}).forEach(function (locale) {
            validLocales.push([locale, allLocales[locale]])
        });

        const localesStore = new Ext.data.ArrayStore({
            fields: ['code', 'text'],
            data : validLocales
        });

        baseItems.push({
            xtype: 'combo',
            fieldLabel: t('datetime_locale'),
            typeAhead: true,
            queryMode: 'local',
            value: this.currentUser.datetimeLocale ?? '',
            listWidth: 400,
            store: localesStore,
            displayField: 'text',
            valueField: 'code',
            forceSelection: true,
            triggerAction: 'all',
            name: 'datetimeLocale',
            listeners: {
                change: function () {
                    this.forceReloadOnSave = true;
                }.bind(this),
                select: function () {
                    this.forceReloadOnSave = true;
                }.bind(this)
            }
        });

        baseItems.push({
            xtype: "checkbox",
            boxLabel: t("show_welcome_screen"),
            name: "welcomescreen",
            checked: this.currentUser.welcomescreen
        });

        baseItems.push({
            xtype: "checkbox",
            boxLabel: t("memorize_tabs"),
            name: "memorizeTabs",
            checked: this.currentUser.memorizeTabs
        });

        generalItems.push({
            xtype: "fieldset",
            title: t('general_settings'),
            items: baseItems
        });

        var passwordField = new Ext.form.field.Text({
            fieldLabel: t("new_password"),
            name: "new_password",
            inputType: "password",
            width: 400,
            enableKeyEvents: true,
            listeners: {
                keyup: passwordCheck,
                afterrender: function (cmp) {
                    cmp.inputEl.set({
                        autocomplete: 'new-password'
                    });
                }
            }
        });

        var retypePasswordField = new Ext.form.field.Text({
            xtype: "textfield",
            fieldLabel: t("retype_password"),
            name: "retype_password",
            inputType: "password",
            width: 400,
            style: "margin-bottom: 20px;",
            enableKeyEvents: true,
            listeners: {
                keyup: passwordCheck,
                afterrender: function (cmp) {
                    cmp.inputEl.set({
                        autocomplete: 'new-password'
                    });
                }
            }
        });

        var passwordHint = new Ext.Container({
            xtype: "container",
            itemId: "password_hint",
            html: t("password_hint"),
            style: "color: red;",
            hidden: true
        });

        generalItems.push({
            xtype: "fieldset",
            title: t("change_password"),
            items: [{
                xtype: "textfield",
                fieldLabel: t("old_password"),
                name: "old_password",
                inputType: "password",
                width: 400,
                hidden: this.currentUser.isPasswordReset,
                listeners: {
                    afterrender: function (cmp) {
                        cmp.inputEl.set({
                            autocomplete: 'current-password'
                        });
                    }
                }
            }, {
                xtype: "fieldcontainer",
                layout: 'hbox',
                items: [

                    passwordField,
                    {
                        xtype: "button",
                        width: 32,
                        style: "margin-left: 8px",
                        iconCls: "catlyn_icon_clear_cache",
                        handler: function () {

                            var pass;

                            while (true) {
                                pass = catlyn.helpers.generatePassword(15);
                                if (catlyn.helpers.isValidPassword(pass)) {
                                    break;
                                }
                            }

                            passwordField.getEl().down('input').set({type: 'text'});

                            passwordField.setValue(pass);
                            retypePasswordField.setValue(pass);

                            passwordCheck(passwordField);
                            passwordCheck(retypePasswordField);
                        }.bind(this)
                    }
                ]
            }, retypePasswordField, passwordHint]
        });

        var twoFactorSettings = new catlyn.settings.profile.twoFactorSettings(this.currentUser.twoFactorAuthentication);
        generalItems.push(twoFactorSettings.getPanel());

        generalItems.push({
            xtype: "fieldset",
            title: t("image"),
            width: '100%',
            items: [
                {
                    xtype: "container",
                    items: [{
                        xtype: "image",
                        id: "catlyn_profile_image_" + this.currentUser.id,
                        src: Routing.generate('catlyn_admin_user_getimage', {id: this.currentUser.id, '_dc': Ext.Date.now()}),
                        width: 45,
                        height: 45
                    }],
                    style: "float:left; margin-right: 10px;max-width:45px;"
                },
                {
                    xtype: "button",
                    text: t("upload"),
                    handler: function () {
                        catlyn.helpers.uploadDialog(
                            Routing.generate('catlyn_admin_user_uploadcurrentuserimage', {id: this.currentUser.id}),
                            null,
                            function () {
                                Ext.getCmp("catlyn_profile_delete_image_" + this.currentUser.id).setVisible(true);
                                catlyn.helpers.reloadUserImage(this.currentUser.id);
                                this.currentUser.hasImage = true;
                            }.bind(this),
                            function () {
                                Ext.MessageBox.alert(t('error'), t("unsupported_filetype"));
                            }.bind(this)
                        );
                    }.bind(this)
                },
                {
                    xtype: "button",
                    iconCls: "catlyn_icon_cancel",
                    tooltip: t("remove"),
                    id: "catlyn_profile_delete_image_" + this.currentUser.id,
                    hidden: !this.currentUser.hasImage,
                    handler: function () {
                        Ext.Ajax.request({
                            url: Routing.generate('catlyn_admin_user_deleteimage', {id: this.currentUser.id}),
                            method: 'DELETE',
                            success: function() {
                                Ext.getCmp("catlyn_profile_delete_image_" + this.currentUser.id).setVisible(false);
                                catlyn.helpers.reloadUserImage(this.currentUser.id);
                                this.currentUser.hasImage = false;
                            }.bind(this)
                        });
                    }.bind(this)
                }
            ]
        });

        this.editorSettings = new catlyn.settings.user.editorSettings(this, this.currentUser.contentLanguages);

        this.basicPanel = new Ext.form.FormPanel({
            border: false,
            items: [{items: generalItems}, this.editorSettings.getPanel()],
            labelWidth: 130
        });


        this.keyBindings = new catlyn.settings.user.user.keyBindings(this, true);

        this.userPanel = new Ext.Panel({
            autoScroll: true,
            items: [this.basicPanel, {
                xtype: "fieldset",
                collapsible: true,
                title: t("key_bindings"),
                items: [this.keyBindings.getPanel()]
            }],
            buttons: [
                {
                    text: t("save"),
                    iconCls: "catlyn_icon_apply",
                    handler: this.saveCurrentUser.bind(this)
                }
            ]
        });


        return this.userPanel;
    },

    saveCurrentUser: function () {
        var values = this.basicPanel.getForm().getFieldValues();
        var contentLanguages = this.editorSettings.getContentLanguages();
        values.contentLanguages = contentLanguages;
        let canBeSaved = true;

        if (values["new_password"]) {
            if (!catlyn.helpers.isValidPassword(values["new_password"])) {
                delete values["new_password"];
                delete values["retype_password"];
                Ext.MessageBox.alert(t('error'), t("password_was_not_changed"));
                canBeSaved = false;
            }

            if(canBeSaved && values["new_password"] !== values["retype_password"]) {
                delete values["new_password"];
                delete values["retype_password"];
                Ext.MessageBox.alert(t('error'), t("password_does_not_match"));
                canBeSaved = false;
            }
        }

        try {
            var keyBindings = Ext.encode(this.keyBindings.getValues());
        } catch (e3) {
            console.log(e3);
        }


        if (canBeSaved) {
            Ext.Ajax.request({
                url: Routing.generate('catlyn_admin_user_updatecurrentuser'),
                method: "PUT",
                params: {
                    id: this.currentUser.id,
                    data: Ext.encode(values),
                    keyBindings: keyBindings
                },
                success: function (response) {
                    try {
                        var res = Ext.decode(response.responseText);
                        if (res.success) {

                            if (this.forceReloadOnSave) {
                                this.forceReloadOnSave = false;

                                Ext.MessageBox.confirm(t("info"), t("reload_catlyn_changes"), function (buttonValue) {
                                    if (buttonValue == "yes") {
                                        window.location.reload();
                                    }
                                }.bind(this));
                            }

                            catlyn.helpers.showNotification(t("success"), t("saved_successfully"), "success");
                            if (contentLanguages) {
                                catlyn.settings.websiteLanguages = contentLanguages;
                                catlyn.currentuser.contentLanguages = contentLanguages.join(',');
                            }
                        } else {
                            catlyn.helpers.showNotification(t("error"), t("saving_failed"), "error", t(res.message));
                        }
                    } catch (e) {
                        catlyn.helpers.showNotification(t("error"), t("saving_failed"), "error");
                    }
                }.bind(this)
            });
        }
    },

    activate: function () {
        Ext.getCmp("catlyn_panel_tabs").setActiveItem("my_profile");
    }
});
