var KitchenImportManager = {
    config: window.KitchenImportConfig || {},

    init: function () {
        var target = Ext.get('kitchenimport-panel-home-div');
        if (!target) { return; }
        target.update(
            '<div class="kitchenimport-dashboard">' +
            '<h2>Импорт кухонь Mebel.com</h2>' +
            '<p>Источник: <code>' + Ext.util.Format.htmlEncode(this.config.feedUrl || '') + '</code></p>' +
            '<p>На этом этапе каталог сохраняется в staging-таблицы. Создание ресурсов MODX пока выключено.</p>' +
            '<p><button id="kitchenimport-sync" class="x-btn-text">Скачать и сохранить фид</button> ' +
            '<button id="kitchenimport-refresh" class="x-btn-text">Обновить статус</button></p>' +
            '<pre id="kitchenimport-result">Проверка состояния...</pre></div>'
        );
        Ext.get('kitchenimport-sync').on('click',this.sync,this);
        Ext.get('kitchenimport-refresh').on('click',this.refresh,this);
        this.refresh();
    },

    request: function (action, callback) {
        Ext.Ajax.request({
            url: this.config.connectorUrl,
            method: 'POST',
            params: { action: action },
            success: function (response) {
                var result;
                try { result=Ext.decode(response.responseText); }
                catch (e) { callback(false,'Сервер вернул некорректный ответ.'); return; }
                if (!result || result.success!==true) {
                    callback(false,result&&result.message?result.message:'Операция завершилась ошибкой.');
                    return;
                }
                callback(true,result);
            },
            failure: function () { callback(false,'Не удалось связаться с MODX connector.'); }
        });
    },

    sync: function () {
        var self=this;
        var output=Ext.get('kitchenimport-result');
        output.update('Загрузка, проверка и сохранение фида...');
        Ext.get('kitchenimport-sync').dom.disabled=true;
        this.request('mgr/feed/sync',function(ok,result){
            Ext.get('kitchenimport-sync').dom.disabled=false;
            if (!ok) {
                output.update('ОШИБКА: '+Ext.util.Format.htmlEncode(result));
                return;
            }
            var lines=[result.message||'Фид сохранён.'];
            var data=result.object||{};
            Ext.iterate(data.stats||{},function(key,value){
                if (Ext.isPrimitive(value)) { lines.push(key+': '+value); }
            });
            if (data.warnings&&data.warnings.length) {
                lines.push('');
                lines.push('ПРЕДУПРЕЖДЕНИЯ:');
                Ext.each(data.warnings,function(warning){lines.push('- '+warning);});
            }
            output.update(Ext.util.Format.htmlEncode(lines.join('\n')));
            self.refresh();
        });
    },

    refresh: function () {
        var output=Ext.get('kitchenimport-result');
        this.request('mgr/feed/status',function(ok,result){
            if (!ok) {
                output.update('Статус пока недоступен: '+Ext.util.Format.htmlEncode(result));
                return;
            }
            var data=result.object||{};
            var lines=['СВОДКА STAGING'];
            Ext.iterate(data.counts||{},function(key,value){lines.push(key+': '+value);});
            if (data.last_run) {
                lines.push('');
                lines.push('Последняя загрузка: '+data.last_run.status);
                lines.push('Начало: '+data.last_run.started_at);
                lines.push('Окончание: '+(data.last_run.finished_at||'—'));
                if (data.last_run.message) {lines.push(data.last_run.message);}
            } else {
                lines.push('Фид ещё не загружался.');
            }
            output.update(Ext.util.Format.htmlEncode(lines.join('\n')));
        });
    }
};
