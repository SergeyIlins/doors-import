var doImport = function (config) {
    config = config || {};
    doImport.superclass.constructor.call(this, config);
};
Ext.extend(doImport, Ext.Component, {
    page: {}, window: {}, grid: {}, tree: {}, panel: {}, combo: {}, config: {}, view: {}, utils: {}
});
Ext.reg('doimport', doImport);

doImport = new doImport();