doImport.window.CreateCat = function (config) {
    config = config || {};
    if (!config.id) {
        config.id = 'doimport-cats-window-create';
    }
    Ext.applyIf(config, {
        title: _('doimport_item_create'),
        width: 550,
        autoHeight: true,
        url: doImport.config.connector_url,
        action: 'mgr/cats/create',
        fields: this.getFields(config),
        keys: [{
            key: Ext.EventObject.ENTER, shift: true, fn: function () {
                this.submit()
            }, scope: this
        }]
    });
    doImport.window.CreateCat.superclass.constructor.call(this, config);
};
Ext.extend(doImport.window.CreateCat, MODx.Window, {

    getFields: function (config) {
        return [
        {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_exid'),
            name: 'ext_id',
            id: config.id + '-ext_id',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_parent_exid'),
            name: 'ext_parent',
            id: config.id + '-ext_parent',
            anchor: '99%',
            allowBlank: true,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_name'),
            name: 'catname',
            id: config.id + '-catname',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'doodle-combo-catlist',
            fieldLabel: _('doimport_cats_siteid'),
            name: 'site_id',
            hiddenName: 'site_id',
            id: config.id + '-site_id',
            anchor: '99%',
            allowBlank: true,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_coef'),
            name: 'price_coef',
            id: config.id + '-price_coef',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_truename'),
            name: 'truename',
            id: config.id + '-truename',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'xcheckbox',
            boxLabel: _('doimport_item_active'),
            name: 'active',
            id: config.id + '-active',
            checked: true,
        }
        ];
    },

    loadDropZones: function () {
    }

});
Ext.reg('doimport-cats-window-create', doImport.window.CreateCat);


doImport.window.UpdateCat = function (config) {
    config = config || {};
    if (!config.id) {
        config.id = 'doimport-cats-window-update';
    }
    Ext.applyIf(config, {
        title: _('doimport_item_update'),
        width: 550,
        autoHeight: true,
        url: doImport.config.connector_url,
        action: 'mgr/cats/update',
        fields: this.getFields(config),
        keys: [{
            key: Ext.EventObject.ENTER, shift: true, fn: function () {
                this.submit()
            }, scope: this
        }]
    });
    doImport.window.UpdateCat.superclass.constructor.call(this, config);
};
Ext.extend(doImport.window.UpdateCat, MODx.Window, {

    getFields: function (config) {
        return [{
            xtype: 'hidden',
            name: 'id',
            id: config.id + '-id',
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_exid'),
            name: 'ext_id',
            id: config.id + '-ext_id',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_parent_exid'),
            name: 'ext_parent',
            id: config.id + '-ext_parent',
            anchor: '99%',
            allowBlank: true,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_name'),
            name: 'catname',
            id: config.id + '-catname',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'doodle-combo-catlist',
            fieldLabel: _('doimport_cats_siteid'),
            name: 'site_id',
            hiddenName: 'site_id',
            id: config.id + '-site_id',
            anchor: '99%',
            allowBlank: true,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_coef'),
            name: 'price_coef',
            id: config.id + '-price_coef',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_cats_truename'),
            name: 'truename',
            id: config.id + '-truename',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'xcheckbox',
            boxLabel: _('doimport_item_active'),
            name: 'active',
            id: config.id + '-active',
        }];
    },

    loadDropZones: function () {
    }

});
Ext.reg('doimport-cats-window-update', doImport.window.UpdateCat);