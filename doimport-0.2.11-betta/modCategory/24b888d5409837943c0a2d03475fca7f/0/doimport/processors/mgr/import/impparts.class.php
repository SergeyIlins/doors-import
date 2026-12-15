<?php
set_time_limit(600);
class doImportImportPartsProcessor  extends modProcessor
{
    private $fdir = MODX_BASE_PATH.'/assets/imdorsfiles/';
    // file_exists

    public function process()
    {
        $file_name = $this->modx->getObject(
            'doImportItem',
            [
                'type' => 'file_name',
                'active' => 1
            ]
        );
        if ($file_name == null) {
            return $this->failure('Не настроен файл товаров');
        }

        if (!file_exists($this->fdir.$file_name->get('itvalue'))) {
            return $this->failure($this->modx->lexicon('Файл товаров не найден'));
        }

        //// окончание проверки

        // Общий массив сообщений
        $mes = [];
        $json = file_get_contents($this->fdir.$file_name->get('itvalue'));
        $this->modx->getService(
            'FullPars', 
            'fullpars', 
            MODX_CORE_PATH . 'components/doimport/extclass/', 
            $json
        );
        // отключаем категории
        // $_sql = "UPDATE `modx_doimport_cats` SET `active` = 0;";
        // $this->modx->exec($_sql);
        $_sql = "UPDATE `modx_doimport_opts` SET `active` = 0;";
        $this->modx->exec($_sql);
        // print_r($this->modx->FullPars->cats);
        $cat_add = $cat_upd = 0;
        foreach ($this->modx->FullPars->cats as $key => $C) {
            $_cat = $this->modx->getObject('doimportCats', ['ext_id' => $C['ext_id']]);
            if ($_cat == null) {
                $_cat = $this->modx->newObject('doimportCats');
                $cat_add++;
                $_cat->set('ext_id', $C['ext_id']);
            } else {
                $cat_upd++;
            }
            $_cat->set('ext_parent', $C['ext_parent']);
            $_cat->set('catname', $C['catname']);
            // $_cat->set('active', $C['active']);
            $_cat->save();
            unset($_cat);
        }
        $mes[] = "[категория] Добавлено ($cat_add) Обновлено ($cat_upd)";
        $mes[] =  $this->add_opts($this->modx->FullPars->color_groups, 'color_groups');
        $mes[] =  $this->add_opts($this->modx->FullPars->colors, 'colors');
        $mes[] =  $this->add_opts($this->modx->FullPars->glasses, 'glasses');
        $mes[] =  $this->add_opts($this->modx->FullPars->accessory_groups, 'accessory_groups');
        $mes[] =  $this->add_opts($this->modx->FullPars->properties, 'properties');
        $mes[] =  $this->add_opts($this->modx->FullPars->property_values, 'property_values');
        $mes[] =  $this->add_opts($this->modx->FullPars->attributes, 'attributes');
        $mes[] =  $this->add_opts($this->modx->FullPars->trademarks, 'trademarks');
        // attribute_value
        

        $this->modx->cacheManager->refresh();
        return $this->success(implode('<br>', $mes), []);
    }
    private function add_opts($_arr, $_type) {
        $cat_add = $cat_upd = 0;
        foreach ($_arr as $key => $C) {
            $_opt = $this->modx->getObject(
                'doimportOpts', 
                [
                    'opt_type' => $_type,
                    'ext_id' => $C['ext_id'],
                ]
            );
            if ($_opt == null) {
                $_opt = $this->modx->newObject('doimportOpts');
                $cat_add++;
                $_opt->set('opt_type', $C['opt_type']);
                $_opt->set('ext_id', $C['ext_id']);
            } else {
                $cat_upd++;
            }
            $_opt->set('ext_parent', $C['ext_parent']);
            $_opt->set('opt_name', $C['opt_name']);
            $_opt->set('opt_more', $C['opt_more']);
            $_opt->set('opt_poz', $C['opt_poz']);
            $_opt->set('active', $C['active']);
            $_opt->save();
            unset($_opt);
        }
        return "[$_type] Добавлено ($cat_add) Обновлено ($cat_upd)";        
    }
}

return 'doImportImportPartsProcessor';