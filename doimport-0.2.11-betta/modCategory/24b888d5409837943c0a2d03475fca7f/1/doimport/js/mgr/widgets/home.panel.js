doImport.panel.Home = function (config) {
	config = config || {};
	Ext.apply(config, {
		baseCls: 'modx-formpanel',
		layout: 'anchor',
		/*
		 stateful: true,
		 stateId: 'doimport-panel-home',
		 stateEvents: ['tabchange'],
		 getState:function() {return {activeTab:this.items.indexOf(this.getActiveTab())};},
		 */
		hideMode: 'offsets',
		items: [{
			html: '<h2>' + _('doimport') + '</h2>',
			cls: '',
			style: {margin: '15px 0'}
		}, {
			xtype: 'modx-tabs',
			defaults: {border: false, autoHeight: true},
			border: true,
			hideMode: 'offsets',
			items: [
			{
				title: _('doimport_items'),
				layout: 'anchor',
				items: [{
					html: _('doimport_intro_msg'),
					cls: 'panel-desc',
				}, {
					xtype: 'doimport-grid-items',
					cls: 'main-wrapper',
				}]
			},
			{
				title: _('doimport_cats'),
				layout: 'anchor',
				items: [{
					html: _('doimport_intro_msg'),
					cls: 'panel-desc',
				}, {
					xtype: 'doimport-grid-cats',
					cls: 'main-wrapper',
				}]
			}
			]
		}]
	});
	doImport.panel.Home.superclass.constructor.call(this, config);
};
Ext.extend(doImport.panel.Home, MODx.Panel);
Ext.reg('doimport-panel-home', doImport.panel.Home);


// top buttons
doImport.panel.ActBar = function (config) {
	config = config || {};
	Ext.apply(config, {
		url: doImport.config.connector_url,
		baseCls: 'modx-actionbuttons',
		style: {
			display: 'flex', 
			'flex-direction': 'row-reverse',
			'align-items': 'center', 
			padding: '0.5rem 1rem',
		},
		html: '<p>' + _('doimport_top_title') + '</p>',
		layout: 'anchor',
		items:[
			{
				text: _('doimport_top_import_parts'),
				xtype: 'button',
				id: 'imp_parts',
				handler: this.transParts
			},
			{
				text: _('doimport_top_trans_aces'),
				xtype: 'button',
				id: 'trans_aces',
				handler: this.transAces
			},
			{
				text: 'Перенос цвета',
				xtype: 'button',
				id: 'trans_colors',
				handler: this.transColors
			},
			// {
			//     text: _('doImport_panel_clean'),
			//     xtype: 'button',
			//     id: 'tv_iko',
			//     handler: this.importClean
			// },
			// {
			//     text: _('doImport_start_depart'),
			//     xtype: 'button',
			//     id: 'depart_iko',
			//     // handler: this.test()
			//     handler: this.departIko
			// },
		]
	})
	doImport.panel.ActBar.superclass.constructor.call(this, config);
}
Ext.extend(doImport.panel.ActBar, MODx.toolbar.ActionButtons, {
	transAces: function(btn, e, _key = 0, _total = 0) {
		if (_key == 0) {
			Ext.Msg.hide();
			Ext.Msg.show({
				title: _('doimport_wait')
				,msg: 'Идет импорт аксесуаров...'
				,buttons: Ext.Msg.OK
			});
		}
		MODx.Ajax.request({
			url: this.url,
			timeout: 600000,
			params: {
				action: 'mgr/import/transaces',
				offset: _key,
				total: _total
				// ids: Ext.util.JSON.encode(ids),
			},
			listeners: {
				success: {
					fn: function (o) {
						console.log(o.object.iter)
						Ext.Msg.hide();
						if (o.object.total > o.object.offset) {
							Ext.Msg.show({
								title: _('doimport_suc')
								,msg: 'Импортировано ' + o.object.offset + ' из ' + o.object.total
								,minWidth: 400
							});

							this.transAces(btn, e, o.object.offset, o.object.total)
						} else {
							Ext.Msg.show({
								title: _('doimport_suc')
								,msg: o.message
								,buttons: Ext.Msg.OK
							});
						}
					}
					, scope: this
					// alert(1) 
				}
				,failure: {
					fn: function () {
						// alert('--Creat TV')
					}
				}
			}
		})
	},
	transColors: function(btn, e, _key = 0, _total = 0) {
		if (_key == 0) {
			Ext.Msg.hide();
			Ext.Msg.show({
				title: _('doimport_wait')
				,msg: 'Идет импорт цветов...'
				,buttons: Ext.Msg.OK
			});
		}
		MODx.Ajax.request({
			url: this.url,
			timeout: 600000,
			params: {
				action: 'mgr/import/transcolors',
				offset: _key,
				total: _total
				// ids: Ext.util.JSON.encode(ids),
			},
			listeners: {
				success: {
					fn: function (o) {
						console.log(o.object.iter)
						Ext.Msg.hide();
						if (o.object.total > o.object.offset) {
							Ext.Msg.show({
								title: _('doimport_wait')
								,msg: 'Импортировано ' + o.object.offset + ' из ' + o.object.total
							});

							this.transColors(btn, e, o.object.offset, o.object.total)
						} else {
							Ext.Msg.show({
								title: _('doimport_suc')
								,msg: o.message
								,buttons: Ext.Msg.OK
							});
						}
					}
					, scope: this
					// alert(1) 
				}
				,failure: {
					fn: function () {
						// alert('--Creat TV')
					}
				}
			}
		})
	},

	transParts: function(btn, e, _key = 0, _total = 0) {
		if (_key == 0) {
			Ext.Msg.hide();
			Ext.Msg.show({
				title: _('doimport_wait')
				,msg: 'Идет импорт товаров...'
				,buttons: Ext.Msg.OK
			});
		}
		MODx.Ajax.request({
			url: this.url,
			timeout: 600000,
			params: {
				action: 'mgr/import/transparts',
				offset: _key,
				total: _total
				// ids: Ext.util.JSON.encode(ids),
			},
			listeners: {
				success: {
					fn: function (o) {
						console.log(o.object.iter)
						Ext.Msg.hide();
						if (o.object.total > o.object.offset) {
							Ext.Msg.show({
								title: _('doimport_wait')
								,msg: 'Импортировано ' + o.object.offset + ' из ' + o.object.total
								,minWidth: 500
							});

							this.transParts(btn, e, o.object.offset, o.object.total)
						} else {
							Ext.Msg.show({
								title: _('doimport_suc')
								,msg: o.message
								,buttons: Ext.Msg.OK
							});
						}
					}
					, scope: this
					// alert(1) 
				}
				,failure: {
					fn: function () {
						// alert('--Creat TV')
					}
				}
			}
		})
	},



	// importClean: function(btn, e) {
	//     Ext.Msg.hide();
	//     Ext.Msg.show({
	//         title: _('doImport_wait')
	//         ,msg: 'Идет очистка данных. По окончании вы увидете оповещение.'
	//         ,buttons: Ext.Msg.OK
	//     });
	//     MODx.Ajax.request({
	//         url: this.url,
	//         timeout: 600000,
	//         params: {
	//             action: 'mgr/import/clean',
	//             // ids: Ext.util.JSON.encode(ids),
	//         },
	//         listeners: {
	//             success: {
	//                 fn: function (o) {
	//                     Ext.Msg.hide();
	//                     Ext.Msg.show({
	//                         title: _('doImport_suc')
	//                         ,msg: o.message
	//                         ,buttons: Ext.Msg.OK
	//                     });
	//                 }
	//                 , scope: this
	//                 // alert(1) 
	//             }
	//             ,failure: {
	//                 fn: function () {
	//                     // alert('--Creat TV')
	//                 }
	//             }
	//         }
	//     })
	// },
});
Ext.reg('doimport-panel-actbar', doImport.panel.ActBar);
