<?php
set_time_limit(600);
class doImportTransCatsProcessor  extends modProcessor
{
	private $prim;
	private $prim_id;
	private $err = [];
    private $fdir = MODX_BASE_PATH.'/assets/imdorsfiles/';
    private $_pdata_item = [];
	private $coef = 1;
	private $parent = 0;
	private $marge_parent = [];
	private $galery = [];
	private $compl_price = [];	// массив цен комплекта
	private $furns_title;	// заголовки фурнитуры
	
	// счетчики
	private $cat_add = 0;
	private $cat_upd = 0;
	private $cat_cont = 0;
    


	private function getAlias($str) {
		$converter = array(
			'а' => 'a',   'б' => 'b',   'в' => 'v',
			'г' => 'g',   'д' => 'd',   'е' => 'e',
			'ё' => 'e',   'ж' => 'zh',  'з' => 'z',
			'и' => 'i',   'й' => 'y',   'к' => 'k',
			'л' => 'l',   'м' => 'm',   'н' => 'n',
			'о' => 'o',   'п' => 'p',   'р' => 'r',
			'с' => 's',   'т' => 't',   'у' => 'u',
			'ф' => 'f',   'х' => 'h',   'ц' => 'c',
			'ч' => 'ch',  'ш' => 'sh',  'щ' => 'sch',
			'ь' => '',  'ы' => 'y',   'ъ' => '',
			'э' => 'e',   'ю' => 'yu',  'я' => 'ya',

			'А' => 'A',   'Б' => 'B',   'В' => 'V',
			'Г' => 'G',   'Д' => 'D',   'Е' => 'E',
			'Ё' => 'E',   'Ж' => 'Zh',  'З' => 'Z',
			'И' => 'I',   'Й' => 'Y',   'К' => 'K',
			'Л' => 'L',   'М' => 'M',   'Н' => 'N',
			'О' => 'O',   'П' => 'P',   'Р' => 'R',
			'С' => 'S',   'Т' => 'T',   'У' => 'U',
			'Ф' => 'F',   'Х' => 'H',   'Ц' => 'C',
			'Ч' => 'Ch',  'Ш' => 'Sh',  'Щ' => 'Sch',
			'Ь' => '',  'Ы' => 'Y',   'Ъ' => '',
			'Э' => 'E',   'Ю' => 'Yu',  'Я' => 'Ya', 
			',' => '', ':' => '', '"' => '',
		);

		$str = strtr($str, $converter);    
		$str = strtolower($str);    
		$str = preg_replace('~[^-a-z0-9_]+~u', '-', $str);    
		$str = trim($str, "-");
		return $str;
	}

	public function process()
	{
		// $cats = $this->modx->getCollection(
		// 	'doImportAcces',
		// 	[
		// 		'active' => 1
		// 	]
		// );
		if (!function_exists('str_contains')) {
		    function str_contains(string $haystack, string $needle): bool
		    {
		        return '' === $needle || false !== strpos($haystack, $needle);
		    }
		}
		$this->modx->getService('zq', 'zq', MODX_CORE_PATH . 'components/doimport/extclass/', []);

		// $file_name = $this->modx->getObject(
  //           'doImportItem',
  //           [
  //               'type' => 'file_name',
  //               'active' => 1
  //           ]
  //       );
  //       if ($file_name == null) {
  //           return $this->failure('Не настроен файл товаров');
  //       }
		if (!$file_name = $this->getSet('file_name')) {
			return $this->failure('Не настроен файл товаров');
		}

        if (!file_exists($this->fdir.$file_name)) {
            return $this->failure($this->modx->lexicon('Файл товаров не найден'));
        }


		$qw = $this->modx->newQuery('doImportParts');
        $qw->where(
            array(
                'active' => 1,
            )
        );
        $limit = $this->modx->getOption('doimport_limit');
        $offset = ($this->getProperty('offset')) ? $this->getProperty('offset') : 0;
        // $c->sortby('Box.name','ASC');
        // $qw->limit($limit,$offset); // limit, offset
        $qw->limit($limit); // limit, offset
		// $this->modx->log(1, '[transaces]: $limit,$offset = '.$limit.', '.$offset);
        // добавление каталогов
        $_parts = $this->modx->getCollection('doImportParts', $qw);

        $_total = ($this->getProperty('total') == 0 ) ? $this->modx->getCount('doImportParts', ['active' => 1]) : $this->getProperty('total');

		if ($_parts == null) {
			return $this->failure('Нет товаров для переноса');
		}
		// $key_tv = $this->modx->getObject(
		// 	'doImportItem',
		// 	[
		// 		'type' => 'key_tv',
		// 		'active' => 1
		// 	]
		// );
		// if ($key_tv == null) {
		// 	return $this->failure('Не настроен TV для внешнего индекса');
		// }
		// // TV для сравнения
		// $this->prim = $key_tv->get('itvalue');
		if (!$this->prim = $this->getSet('key_tv')) {
			return $this->failure('Не настроен TV для внешнего индекса');
		}

		$this->prim_id = $this->modx->getObject('modTemplateVar', ['name' => $this->prim ])->get('id');
		// категории для склейки изображений
		// $parent_merge = $this->modx->getObject(
		// 	'doImportItem',
		// 	[
		// 		'type' => 'marge_parent',
		// 		'active' => 1
		// 	]
		// );
		// if ($parent_merge == null) {
		// 	return $this->failure('Не настроены категории для склейки изображений');
		// }
		if (!$parent_merge = $this->getSet('marge_parent')) {
			return $this->failure('Не настроены категории для склейки изображений');
		}

		if (!$aces_parent_korob_mnoj = $this->getSet('aces_parent_korob_mnoj')) {
			return $this->failure('Не настроены множитель коробки');
		}

		if (!$aces_parent_nalich_mnoj = $this->getSet('aces_parent_nalich_mnoj')) {
			return $this->failure('Не настроены множитель наличника');
		}

		// TV для сравнения
		$this->marge_parent = explode(',', $parent_merge);
		
		//// окончание проверки
		// получение заголовков фурнитуры
        $this->furns_title = $this->modx->getCollection('doImportFurn', ['active' => 1]);

        $json = file_get_contents($this->fdir.$file_name);
        $this->modx->getService(
            'FullPars', 
            'fullpars', 
            MODX_CORE_PATH . 'components/doimport/extclass/', 
            $json
        );

		// Общий массив сообщений
		// $_res = $this->modx->newObject('modResource');
		// $_res->set('pagetitle', 'blabla');
		// $_res->save();
		// return;
		$mes = [];
		foreach ($_parts as $key => $P) {
			$_P = $P->toArray();
			$_pdata = unserialize($_P['ext_value']);
			$pagetitle = $this->getTitle($_pdata);
			if ($pagetitle == null) { // если категория не настроена 
				$P->set('active', 0); 
				$P->save();
				$this->cat_cont++;
				continue;
			}
			$typeimg = $this->getImage($_pdata);
			$this->compl_price = []; //сбрасываем массив комплекта
			$this->_pdata_item = [
				'fields' => [
					'template'      => 6,
					'show_in_tree'  => 1,
					'published'     => 1,
					'pagetitle'     => $pagetitle,
					'longtitle'     => $pagetitle,
					'alias'         => $_P['ext_id'].'-'.$this->getAlias($pagetitle),
					'parent'        => $this->parent,
					'context_key'   => 'web',
				],
				'tvs' => [
					$this->prim   => $_pdata['vendor_code'],
					'price'       => ($_pdata['discount_dealer'] > 0) ? round(($_pdata['price']*(100 - $_pdata['discount_dealer'])/100), 0) : round(($_pdata['price']*$this->coef), 0),
					'price_old'   => ($_pdata['discount_dealer'] > 0) ? $_pdata['price'] : '',
					'made'        => $this->modx->FullPars->getTrademark($_pdata['trademark_id']),
					'typeimg'     => $typeimg,
					'acsessuar'   => $this->getAceses($_pdata['accessory_group_id']),
				],
			];
			if (count($this->galery) > 0) {
				$this->_pdata_item['tvs']['galer'] = json_encode($this->galery);
			} else {
				$this->_pdata_item['tvs']['galer'] = '';
			}
			// foreach ($variable as $key => $value) {
			// 	// code...
			// }
	        /// ****************** typeimg
			// цвет
			$color_data = $this->modx->runSnippet(
	        	'pdoResources', 
	        	[
	        		'parents'    => $color_parent_id,
	        		'includeTVs' => 'bravo_color_id',
	        		'tvFilters'  => 'bravo_color_id=='.$_pdata['color_id'],
	        		'limit'      => 1,
	        		'return'     => 'data',
	        	]
	        );
	        if ($color_data['0']['id'] > 0) {
				$this->_pdata_item['tvs']['color_id'] = $color_data['0']['id'];
	        	// code...
	        }
	        foreach ($_pdata['properties'] as $propkey => $prop) {
	        	if ($prop['id'] == 1) {
					$this->_pdata_item['fields']['decription'] = $this->getOptVal($prop['value_id']);
					$this->_pdata_item['fields']['content'] = $this->_pdata_item['fields']['decription'];
	        	} else {
	        		$this->getTvsVal($prop);
	        	}
	        }
	        // размеры
	        $migs_i = 1;
	        $size_price_sku = [];
	        foreach ($_pdata['options'] as $optkey => $opt) {
		        $size_price_sku[] = [
		        	'MIGX_id' => $migs_i,
		        	'MIGX_formname' => 'size_price_sku',
		        	'size' => $opt['title'],
		        	'price' => round(($opt['price']*$this->coef), 0),
		        	'sku' => $opt['vendor_code'],
		        ];
		        $migs_i++;
	        }
			$this->_pdata_item['tvs']['size_price_sku'] = json_encode($size_price_sku);
	        // @размеры
	        $this->_pdata_item['tvs']['furnitura'] = '';
	        if (count($_pdata['accessory_properties']) > 0) {
				$this->getFurnitura($_pdata['accessory_properties']);
	        	// code...
	        }
			// комплект
			if (count($this->compl_price)) {
				$nal = ($this->compl_price['nalT']) ? $this->compl_price['nalT'] : $this->compl_price['nal'];
				$cor = ($this->compl_price['corT']) ? $this->compl_price['corT'] : $this->compl_price['cor'];
		
				$this->_pdata_item['tvs']['price_p'] = round(($this->_pdata_item['tvs']['price'] + $nal * $aces_parent_nalich_mnoj + $cor * $aces_parent_korob_mnoj), 0);
			}

			// ******
			// @комплект
			// // поиск комплекта для двери
			// $this->getComplect($_pdata['vendor_code']);
			// $this->modx->log(1, '[transaces]: $this->_pdata_item = '.print_r($this->_pdata_item, true));
			// поиск значения в ТВ
			$res_id_tv = $this->modx->getObject('modTemplateVarResource', [ 'tmplvarid' => $this->prim_id, 'value' => $_pdata['vendor_code'] ]);
			// если не нашли в тв
			if ($res_id_tv == null) {
				$this->err[] = '[$res_id_tv] не найден товар = '.$_pdata['vendor_code'];

				// ищем по заголовку
				$res = $this->modx->getObject('modResource', ['pagetitle' => $_pdata['title'] ]);
				if ($res == null) {
					$this->add_res($this->_pdata_item);
				} else {
					$this->_pdata_item['id'] = $res->get('id');
					$this->upd_res($this->_pdata_item);
				}
				unset($res);
			} else {
				$this->_pdata_item['id'] = $res_id_tv->get('contentid');
				// unset(var)
				$this->upd_res($this->_pdata_item);
			}
			// if ($res == null) {
			// 	$res = $this->modx->getObject('modResource', ['id' => $res_id ]);
			// }
			// // TODO нужно понять что еще нужно обновить
			// $res->setTVValue($this->prim, $_cat['ext_id']);
			// $res->save();
			$P->set('active', 0);
			$P->save();
			$this->_pdata_item = [];
			unset($_pdata, $res_id_tv, $_P);
		}
		$iter = '[Товары] Добавлено ('.$this->cat_add.') Обновлено ('.$this->cat_upd.') Пропущено ('.$this->cat_cont.')';
		$mes[] = '[Товары] Импорт окончен';
		// attribute_value
		

		$this->modx->cacheManager->refresh();
		return $this->success(implode('<br>', $mes), ['total' => $_total, 'offset' => $offset + $limit, 'iter' => $iter, 'err' => $this->err]);
	}

	// private function add_item($item = [], $tvs = [])
	// {
	// 	$group = $this->modx->runProcessor('resource/create', $item);
	// 	$this->cat_add++;
	// 	return $group->response['object']['id']; 
	// }
	
	// private function upd_item($item = [])
	// {
	// 	$group = $this->modx->runProcessor('resource/update', $item);
	// 	// $_res = $this->modx
	// 	$this->cat_upd++;
	// 	return $group->response['object']['id']; 
	// }
	/**
	 * 
	 $item = [
	  	'id' => 0,
	  	'fields' => [
			'pagetitle' => '',
	  	],
	  	'tvs' => [
	  		'tvname' => '',
	  	],
	 ];
	*/

	private function getOptVal($id) {
		foreach ($this->modx->FullPars->parts['property_values'] as $key => $pval) {
			if ($pval['id'] == $id) {
				return $pval['title'];
			}
		}
	}
	private function getTvsVal($prop) {
		$tvs = $this->modx->getObject('doImportProps', ['ext_id' => $prop['id'], 'active' => 1]);
		if ($tvs == null) {
			return;
		}
		$this->_pdata_item['tvs'][$tvs->get('tv_name')] = $this->getOptVal($prop['value_id']);
	}
	private function upd_res($item = [])
	{
		// $this->err[] = '[upd_res] массив обновления'.print_r($item, true);
		if ($item['id'] > 0) {
			$_res = $this->modx->getObject('modResource', $item['id']);
			if ($_res == null) {
				return false;
			}
		}
		if (count($item['fields']) > 0) {
			foreach ($item['fields'] as $fkey => $F) {
				$_res->set($fkey, $F);
			}
		}
		if (count($item['tvs']) > 0) {
			foreach ($item['tvs'] as $tkey => $T) {
				$_res->setTVValue($tkey, $T);
			}
		}
		$_res->save();
		$this->cat_upd++;
		unset($_res);
		return true; 
	}
	private function add_res($item = [])
	{
		$_res = $this->modx->newObject('modResource');
		if (count($item['fields']) > 0) {
			foreach ($item['fields'] as $fkey => $F) {
				$_res->set($fkey, $F);
			}
		}
		$_res->save();
		if (count($item['tvs']) > 0) {
			$_res_tv = $this->modx->getObject('modResource', $_res->get('id'));
			foreach ($item['tvs'] as $tkey => $T) {
				$_res_tv->setTVValue($tkey, $T);
			}
			$_res_tv->save();
		}
		$this->cat_add++;
		unset($_res);
		return true; 
	}
	private function getImage($part) {
		$this->galery = []; // сброс для итераций
		if (isset($part['pictures']['0'])) {
			$img_list = [];
			foreach ($part['pictures'] as $key => $url) {
				if ($url['large'] != null) {
					$img_url = $url['large'];
				} elseif ($url['small'] != null) {
					$img_url = $url['small'];
				} else {
					$img_url = '/assets/images/none.gif';
				}
				$img_list[] = $img_url;
			}
			if (!in_array($this->modx->getParentIds($this->parent, 2, ['context' => 'web'])['0'], $this->marge_parent)) {
				$canon_img = $this->putImg($img_list[0], $part['category_id']);
				if (count($img_list) > 1) {
					unset($img_list['0']);
					$this->getGallery($img_list, $part['category_id']);
				}
				return $canon_img;
			} else {
				$name_img = basename($img_url);
				$path_img = $this->modx->zq->create_fold('partimg/'.$part['category_id']);
				$path_img_full = MODX_BASE_PATH.$path_img.$name_img;
				if (!file_exists($path_img_full)) {
					return $this->modx->zq->mergImg($img_list, 'partimg/'.$part['category_id']);
				}
				return $path_img.$name_img;
			}
		} else {

			if ($part['pictures']['large'] != null) {
				$img_url = $part['pictures']['large'];
			} elseif ($part['pictures']['small'] != null) {
				$img_url = $part['pictures']['small'];
			} else {
				return '/assets/images/none.gif';
			}
		}
		return $this->putImg($img_url, $part['category_id']);
	}
	private function getGallery($img_arr, $cat=0) {
        $migs_i = 1;
		foreach ($img_arr as $url) {
			$img = $this->putImg($url, $cat);
	        $this->galery[] = [
	        	'MIGX_id' => $migs_i,
	        	'title'   => '',
	        	'imag' => $img,
	        ];
	        $migs_i++;
		}
	}
	// кладем фотку в папку
	private function putImg($img_url, $cat = 0) {
		$name_img = basename($img_url);
		$path_img = $this->modx->zq->create_fold('partimg/'.$cat);
		$path_img_full = MODX_BASE_PATH.$path_img.$name_img;
		if (!file_exists($path_img_full)) {
			$file = file_get_contents($img_url);
			file_put_contents($path_img_full, $file);
		}
		return $path_img.$name_img;
	}

	private function getTitle($data){
		$_cat = $this->modx->getObject(
			'doimportCats', 
			[
				'active' => 1,
				'ext_id' => $data['category_id'],
			]
		);
		if ($_cat == null) {
			return;
		}
		$this->parent = $_cat->get('site_id');
		$this->coef = $_cat->get('price_coef') / 100;
		$this->err[] = '[parent] массив $this->_pdata_item[fields][parent] '.$this->_pdata_item['fields']['parent'];
		$this->err[] = '[price_coef] массив $this->coef '.$this->coef;

		// $_cat_title = $this->getCatTitle($data['category_id']);
		$_cat_title = $_cat->get('truename');
		$_cat_title .= ' '.$data['title'];

		if ($data['color_id'] != null) {
			$_cat_title .= ' '.$this->getColorTitle($data['color_id']);
		}

		if ($data['glass_id'] != null) {
			$_cat_title .= ' '.$this->getGlassTitle($data['glass_id']);
		}
		return str_replace('/', " ", $_cat_title);
	}

	private function getCatTitle($id) {
		foreach ($this->modx->FullPars->parts['categories'] as $key => $value) {
			if ($value['id'] == $id) {
				if ($value['parent_id'] != null) {
					return $this->getCatTitle($value['parent_id']);
				} else {
					return $value['title'];
				}
			}
		}
	}

	private function getColorTitle($id) {
		foreach ($this->modx->FullPars->parts['colors'] as $key => $value) {
			if ($value['id'] == $id) {
				$result = '';
				if ($value['parent_id'] != null) {
					$result .= $this->getColorGroupTitle($value['parent_id']) .' ';
				}
				$result .= $value['title'];
				return $result;
			}
		}
	}

	private function getColorGroupTitle($id) {
		foreach ($this->modx->FullPars->parts['color_groups'] as $key => $value) {
			if ($value['id'] == $id) {
				return $value['title'];
			}
		}
	}

	private function getGlassTitle($id) {
		foreach ($this->modx->FullPars->parts['glasses'] as $key => $value) {
			if ($value['id'] == $id) {
				return $value['title'];
			}
		}
	}

	private function getAceses($id) {
		$aces_id = [];
		foreach ($this->modx->FullPars->parts['accessories'] as $key => $value) {
			if ($value['accessory_group_id'] == $id) {
				$res_id = $this->modx->getObject('modTemplateVarResource', [ 'tmplvarid' => $this->prim_id, 'value' => $value['vendor_code'] ]);
				if ($res_id != null) {
					$aces_id[] = $res_id->get('contentid');
					$this->getComplect($res_id->get('contentid'));
				} else {
					$this->err[] = '[$res_id] не найден аксесуар = '.$value['vendor_code'];
				}
				unset($res_id);
			}
		}
		// $this->err[] = '[getAceses] массив getAceses'.print_r($aces_id, true);
		return implode('||', $aces_id);
	}
	private function getComplect($_id) {
		$_res = $this->modx->getObject('modResource', $_id);
		if ($_res != 'null') {
			if (str_contains($_res->get('pagetitle'), 'Наличник')) {
				if (str_contains($_res->get('pagetitle'), 'Наличник "Т"')) {
					if (!str_contains($_res->get('pagetitle'), 'Тип-')) { // если нет слова тип- то берем
						$this->compl_price['nalT'] = $_res->getTVValue('price');
					}
				} else {
					if (!str_contains($_res->get('pagetitle'), 'Тип-')) { // если нет слова тип- то берем
						$this->compl_price['nal'] = $_res->getTVValue('price');
					}
				}
			}
			if (str_contains($_res->get('pagetitle'), 'Коробка')) {
				if (str_contains($_res->get('pagetitle'), 'Коробка "Т"')) {
					$this->compl_price['corT'] = $_res->getTVValue('price');
				} else {
					$this->compl_price['cor'] = $_res->getTVValue('price');
				}
			}
		}
		unset($_res);
	}
	// private function getComplectPrice($_nal, $_cor){
	// 	$nal = ($this->compl_price['nalT']) ? $this->compl_price['nalT'] : $this->compl_price['nal'];
	// 	$cor = ($this->compl_price['corT']) ? $this->compl_price['corT'] : $this->compl_price['cor'];
	// 	return $nal*$_nal + $cor*$_cor;
	// }
	private function getSet($par_name) {
		$_obj = $this->modx->getObject(
			'doImportItem',
			[
				'type' => $par_name,
				'active' => 1
			]
		);
		if ($_obj == null) {
			return false;
		}
		return $_obj->get('itvalue');

	}

	// $_pdata['properties']
	private function getFurnitura($data){
        $migs_i = 1;
        $furnitura = [];
        foreach ($data as $optkey => $opt) {
    
        	foreach ($this->furns_title as $key => $F) {
        		if ($F->get('ext_id') == $opt['id']) {
					// $this->modx->log(1, '[getFurnitura]: $opt = '.print_r($opt, true));
			        $furnitura[] = [
			        	'MIGX_id' => $migs_i,
			        	'MIGX_formname' => 'funitura_name',
			        	'title' => $F->get('ext_title'),
			        	'desc' => $this->getOptVal($opt['value_id']),
			        ];
			        $migs_i++;
        		}
        	}
        }
		$this->_pdata_item['tvs']['furnitura'] = json_encode($furnitura);
	}
}

return 'doImportTransCatsProcessor';