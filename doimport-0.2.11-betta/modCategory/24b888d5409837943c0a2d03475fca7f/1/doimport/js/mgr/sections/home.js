doImport.page.Home = function (config) {
    config = config || {};
    Ext.applyIf(config, {
        components: [
        {
            xtype: 'doimport-panel-actbar'
            ,renderTo: Ext.get('modx-action-buttons-container') ? 'modx-action-buttons-container' : 'modx-container'
        },
        {
            xtype: 'doimport-panel-home',
            renderTo: 'doimport-panel-home-div'
        }
        ]
    });
    doImport.page.Home.superclass.constructor.call(this, config);
};
Ext.extend(doImport.page.Home, MODx.Component);
Ext.reg('doimport-page-home', doImport.page.Home);