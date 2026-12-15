doImport.combo.Search = function (config) {
    config = config || {};
    Ext.applyIf(config, {
        xtype: 'twintrigger',
        ctCls: 'x-field-search',
        allowBlank: true,
        msgTarget: 'under',
        emptyText: _('search'),
        name: 'query',
        triggerAction: 'all',
        clearBtnCls: 'x-field-search-clear',
        searchBtnCls: 'x-field-search-go',
        onTrigger1Click: this._triggerSearch,
        onTrigger2Click: this._triggerClear,
    });
    doImport.combo.Search.superclass.constructor.call(this, config);
    this.on('render', function () {
        this.getEl().addKeyListener(Ext.EventObject.ENTER, function () {
            this._triggerSearch();
        }, this);
    });
    this.addEvents('clear', 'search');
};
Ext.extend(doImport.combo.Search, Ext.form.TwinTriggerField, {

    initComponent: function () {
        Ext.form.TwinTriggerField.superclass.initComponent.call(this);
        this.triggerConfig = {
            tag: 'span',
            cls: 'x-field-search-btns',
            cn: [
                {tag: 'div', cls: 'x-form-trigger ' + this.searchBtnCls},
                {tag: 'div', cls: 'x-form-trigger ' + this.clearBtnCls}
            ]
        };
    },

    _triggerSearch: function () {
        this.fireEvent('search', this);
    },

    _triggerClear: function () {
        this.fireEvent('clear', this);
    },

});
Ext.reg('doimport-combo-search', doImport.combo.Search);
Ext.reg('doimport-field-search', doImport.combo.Search);

// список названий оций

doImport.combo.CatList = function(config) {
    config = config || {};
    Ext.applyIf(config,{
        url: doImport.config.connectorUrl
        ,fields: ['id','pagetitle']
        ,autoSelect:true
        ,listEmptyText: ''
        ,allowBlank : true
        ,baseParams: {
            action: 'mgr/cats/getlistsite'
            , limit: 0
        }
        ,mode: 'remote'
        // ,pageSize: 20
        ,lazyRender: true
        ,editable: true
        // typeAhead: true,
        ,minChars: 1
        ,displayField: 'pagetitle'
        ,valueField: 'id'
        ,triggerConfig: {
            tag: 'span',
            cls: 'x-field-combo-btns-catlist',
            cn: [
                {tag: 'div', cls: 'x-form-trigger x-field-combo-list'},
                {tag: 'div', cls: 'x-form-trigger x-field-combo-mytrigger x-field-search-clear'}
            ]
        }
        ,onTriggerClickCatList: function(event, btn){
            // В данном примере используется другой способ проверки (для разнообразия)
            if (btn && Ext.get(btn).hasClass('x-field-combo-trigcatlist')) {
                this.clearValue();
                // alert('Нажата кнопка триггера 2');
            } else {
                // Вызываем родительский метод, который выводит список
                // MODx.combo.OptList.superclass.onTriggerClickOps.call(this);
                MODx.combo.ComboBox.superclass.onTriggerClickCatList.call(this);
            }
        }
    });
    doImport.combo.CatList.superclass.constructor.call(this,config);
};
Ext.extend(doImport.combo.CatList,MODx.combo.ComboBox);
Ext.reg('doodle-combo-catlist',doImport.combo.CatList);