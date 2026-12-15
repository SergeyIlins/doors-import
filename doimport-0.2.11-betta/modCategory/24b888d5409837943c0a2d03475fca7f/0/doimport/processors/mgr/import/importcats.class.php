<?php
set_time_limit(600);
class doImportImportCatsProcessor  extends modProcessor
{
    private $fdir = MODX_BASE_PATH.'/assets/imdorsfiles/';
    private $json_url = 'http://dveri.com/export/json/nn';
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

        // if (!file_exists($this->fdir.$file_name->get('itvalue'))) {
        //     return $this->failure($this->modx->lexicon('Файл товаров не найден'));
        // }

        //// окончание проверки

        // Общий массив сообщений
        $mes = [];
        $json = file_get_contents($this->json_url);
        $file_push = file_put_contents($this->fdir.$file_name->get('itvalue'), $json);
        // $json = file_get_contents($this->fdir.$file_name->get('itvalue'));
        $this->modx->getService(
            'FullPars', 
            'fullpars', 
            MODX_CORE_PATH . 'components/doimport/extclass/', 
            $json
        );
        // отключаем категории
        // $_sql = "UPDATE `modx_doimport_cats` SET `active` = 0;";
        // $this->modx->exec($_sql);
        $_sql = "TRUNCATE `modx_doimport_parts`;";
        $this->modx->exec($_sql);
        $_sql = "TRUNCATE `modx_doimport_acces`;";
        $this->modx->exec($_sql);
        $_sql = "TRUNCATE `modx_doimport_colors`;";
        $this->modx->exec($_sql);
        $_sql = "UPDATE `modx_doimport_opts` SET `active` = 0;";
        $this->modx->exec($_sql);
        // print_r($this->modx->FullPars->cats);
        $cat_add = $cat_upd = $part_add = $aces_add = $color_add = $prop_add = $prop_upd = $furn_upd = $furn_upd = 0;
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

        foreach ($this->modx->FullPars->parts['products'] as $key => $P) {
            $_part = $this->modx->newObject('doImportParts');
            $_part->set('ext_id', $P['id']);
            $_part->set('ext_parent', $P['category_id']);
            $_part->set('ext_value', serialize($P));
            $_part->save();
            $part_add++;
            unset($_part);
        }
        $mes[] = "[товары] Добавлено ($part_add)";

        foreach ($this->modx->FullPars->parts['accessories'] as $akey => $A) {
            $_part = $this->modx->newObject('doImportAcces');
            $_part->set('ext_id', $A['id']);
            $_part->set('ext_value', serialize($A));
            $_part->save();
            $aces_add++;
            unset($_part);
        }
        $mes[] = "[Аксесуары] Добавлено ($aces_add)";
        foreach ($this->modx->FullPars->parts['colors'] as $akey => $col) {
            if ($col['color_group_id'] != null) {
                $col['title'] = $this->getColorName($col['color_group_id'], $col['title']);
            }
            $_part = $this->modx->newObject('doImportColors');
            $_part->set('ext_id', $col['id']);
            $_part->set('ext_value', serialize($col));
            $_part->save();
            $color_add++;
            unset($_part);
        }
        $mes[] = "[Цвет] Добавлено ($color_add)";

        foreach ($this->modx->FullPars->parts['properties'] as $pkey => $prop) {
            $_prop = $this->modx->getObject('doImportProps', ['ext_id' => $prop['id'] ] );
            if ($_prop == null) {
                $_prop = $this->modx->newObject('doImportProps');
                $_prop->set('ext_id', $prop['id']);
                $prop_add++;
            } else {
                $prop_upd++;
            }
            $_prop->set('ext_title', $prop['title']);
            $_prop->save();
            unset($_part);
        }
        $mes[] = "[Параметры] Добавлено ($prop_add) Обновлено ($prop_upd)";

        foreach ($this->modx->FullPars->parts['properties'] as $pkey => $prop) {
            $_prop = $this->modx->getObject('doImportFurn', ['ext_id' => $prop['id'] ] );
            if ($_prop == null) {
                $_prop = $this->modx->newObject('doImportFurn');
                $_prop->set('ext_id', $prop['id']);
                $furn_add++;
            } else {
                $furn_upd++;
            }
            $_prop->set('ext_title', $prop['title']);
            $_prop->save();
            unset($_part);
        }
        $mes[] = "[категории фурнитуры] Добавлено ($furn_add) Обновлено ($furn_upd)";
        // $mes[] =  $this->add_opts($this->modx->FullPars->color_groups, 'color_groups');
        // $mes[] =  $this->add_opts($this->modx->FullPars->colors, 'colors');
        // $mes[] =  $this->add_opts($this->modx->FullPars->glasses, 'glasses');
        // $mes[] =  $this->add_opts($this->modx->FullPars->accessory_groups, 'accessory_groups');
        // $mes[] =  $this->add_opts($this->modx->FullPars->properties, 'properties');
        // $mes[] =  $this->add_opts($this->modx->FullPars->property_values, 'property_values');
        // $mes[] =  $this->add_opts($this->modx->FullPars->attributes, 'attributes');
        // $mes[] =  $this->add_opts($this->modx->FullPars->trademarks, 'trademarks');
        // attribute_value
        

        $this->modx->cacheManager->refresh();
        return $this->success(implode('<br>', $mes), []);
    }

    private function getColorName($gr_id, $c_name) {
        foreach ($this->modx->FullPars->parts['color_groups'] as $key => $g) {
            if ($g['id'] == $gr_id) {
                return $g['title'].' '.$c_name;
            }
        }
        return $c_name;

    }
    // private function add_opts($_arr, $_type) {
    //     $cat_add = $cat_upd = 0;
    //     foreach ($_arr as $key => $C) {
    //         $_opt = $this->modx->getObject(
    //             'doimportOpts', 
    //             [
    //                 'opt_type' => $_type,
    //                 'ext_id' => $C['ext_id'],
    //             ]
    //         );
    //         if ($_opt == null) {
    //             $_opt = $this->modx->newObject('doimportOpts');
    //             $cat_add++;
    //             $_opt->set('opt_type', $C['opt_type']);
    //             $_opt->set('ext_id', $C['ext_id']);
    //         } else {
    //             $cat_upd++;
    //         }
    //         $_opt->set('ext_parent', $C['ext_parent']);
    //         $_opt->set('opt_name', $C['opt_name']);
    //         $_opt->set('opt_more', $C['opt_more']);
    //         $_opt->set('opt_poz', $C['opt_poz']);
    //         $_opt->set('active', $C['active']);
    //         $_opt->save();
    //         unset($_opt);
    //     }
    //     return "[$_type] Добавлено ($cat_add) Обновлено ($cat_upd)";        
    // }
}

return 'doImportImportCatsProcessor';