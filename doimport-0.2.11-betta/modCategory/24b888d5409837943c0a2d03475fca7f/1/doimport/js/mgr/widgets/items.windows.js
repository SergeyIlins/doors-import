doImport.window.CreateItem = function (config) {
    config = config || {};
    if (!config.id) {
        config.id = 'doimport-item-window-create';
    }
    Ext.applyIf(config, {
        title: _('doimport_item_create'),
        width: 550,
        autoHeight: true,
        url: doImport.config.connector_url,
        action: 'mgr/item/create',
        fields: this.getFields(config),
        keys: [{
            key: Ext.EventObject.ENTER, shift: true, fn: function () {
                this.submit()
            }, scope: this
        }]
    });
    doImport.window.CreateItem.superclass.constructor.call(this, config);
};
Ext.extend(doImport.window.CreateItem, MODx.Window, {

    getFields: function (config) {
        return [
        {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_type'),
            name: 'type',
            id: config.id + '-type',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_name'),
            name: 'name',
            id: config.id + '-name',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_itvalue'),
            name: 'itvalue',
            id: config.id + '-itvalue',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textarea',
            fieldLabel: _('doimport_item_description'),
            name: 'description',
            id: config.id + '-description',
            height: 150,
            anchor: '99%'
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
Ext.reg('doimport-item-window-create', doImport.window.CreateItem);


doImport.window.UpdateItem = function (config) {
    config = config || {};
    if (!config.id) {
        config.id = 'doimport-item-window-update';
    }
    Ext.applyIf(config, {
        title: _('doimport_item_update'),
        width: 550,
        autoHeight: true,
        url: doImport.config.connector_url,
        action: 'mgr/item/update',
        fields: this.getFields(config),
        keys: [{
            key: Ext.EventObject.ENTER, shift: true, fn: function () {
                this.submit()
            }, scope: this
        }]
    });
    doImport.window.UpdateItem.superclass.constructor.call(this, config);
};
Ext.extend(doImport.window.UpdateItem, MODx.Window, {

    getFields: function (config) {
        return [{
            xtype: 'hidden',
            name: 'id',
            id: config.id + '-id',
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_type'),
            name: 'type',
            id: config.id + '-type',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_name'),
            name: 'name',
            id: config.id + '-name',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textfield',
            fieldLabel: _('doimport_item_itvalue'),
            name: 'itvalue',
            id: config.id + '-itvalue',
            anchor: '99%',
            allowBlank: false,
        }, {
            xtype: 'textarea',
            fieldLabel: _('doimport_item_description'),
            name: 'description',
            id: config.id + '-description',
            anchor: '99%',
            height: 150,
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
Ext.reg('doimport-item-window-update', doImport.window.UpdateItem);