<?php
set_time_limit(600);
class doImportTransColorsProcessor  extends modProcessor
{
	private $prim = 'bravo_color_id';
	private $prim_id;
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
		// 	'doImportColors',
		// 	[
		// 		'active' => 1
		// 	]
		// );
		$this->modx->getService('zq', 'zq', MODX_CORE_PATH . 'components/doimport/extclass/', []);

		$qw = $this->modx->newQuery('doImportColors');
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
        $_aces = $this->modx->getCollection('doImportColors', $qw);

        $_total = ($this->getProperty('total') == 0 ) ? $this->modx->getCount('doImportColors', ['active' => 1]) : $this->getProperty('total');

		if ($_aces == null) {
			return $this->failure('Нет цвета для переноса');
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
		$this->prim_id = $this->modx->getObject('modTemplateVar', ['name' => $this->prim ])->get('id');

		$parent = $this->modx->getObject(
			'doImportItem',
			[
				'type' => 'color_parent',
				'active' => 1
			]
		);
		if ($parent == null) {
			return $this->failure('Не настроен ID категории цвета');
		}
		$parent_id = $parent->get('itvalue');

		//// окончание проверки

		// Общий массив сообщений
		// $_res = $this->modx->newObject('modResource');
		// $_res->set('pagetitle', 'blabla');
		// $_res->save();
		// return;
		$mes = [];
		foreach ($_aces as $key => $A) {
			$_A = $A->toArray();
			$_adata = unserialize($_A['ext_value']);
			$color_img = $this->getImage($_adata);
			$_adata_item = [
				'fields' => [
					'template'      => 15,
					'show_in_tree'  => 0,
					'published'     => 1,
					'pagetitle'     => $_adata['title'],
					'alias'         => $_A['ext_id'].'-'.$this->getAlias($_adata['title']),
					'parent'        => $parent_id,
					'context_key'   => 'web',
				],
				'tvs' => [
					$this->prim => $_adata['id'],
					'color_img' => $color_img,
				],
			];
			// $this->modx->log(1, '[transaces]: $_adata_item = '.print_r($_adata_item, true));
			// поиск значения в ТВ
			$res_id_tv = $this->modx->getObject('modTemplateVarResource', [ 'tmplvarid' => $this->prim_id, 'value' => $_adata['id'] ]);
			// если не нашли в тв
			if ($res_id_tv == null) {
				// ищем по заголовку
				$res = $this->modx->getObject('modResource', ['pagetitle' => $_adata['title'] ]);
				if ($res == null) {
					$_adata_item['id'] = $this->add_res($_adata_item);
				} else {
					$_adata_item['id'] = $res->get('id');
					unset($_adata_item['fields']['pagetitle']);
					$this->upd_res($_adata_item);
				}
				unset($res);
			} else {
				if ($this->modx->getCount('modTemplateVarResource', [ 'tmplvarid' => $this->prim_id, 'value' => $_adata['vendor_code'] ]) > 1) {
					$this->cat_cont++;
					$A->set('active', 0);
					$A->save();
					continue;
				}
				$_adata_item['id'] = $res_id_tv->get('contentid');
				unset($_adata_item['fields']['pagetitle']);
				// unset(var)
				$this->upd_res($_adata_item);
			}
			// if ($res == null) {
			// 	$res = $this->modx->getObject('modResource', ['id' => $res_id ]);
			// }
			// // TODO нужно понять что еще нужно обновить
			// $res->setTVValue($this->prim, $_cat['ext_id']);
			// $res->save();
			$A->set('active', 0);
			$A->set('site_id', $_adata_item['id']);
			$A->save();
			unset($_adata, $_adata_item, $res_id_tv, $_A);
		}
		$iter = '[Цвета] Добавлено ('.$this->cat_add.') Обновлено ('.$this->cat_upd.') Пропущено ('.$this->cat_cont.')';
		$mes[] = '[Цвета] Импорт окончен';
		// attribute_value
		

		$this->modx->cacheManager->refresh();
		return $this->success(implode('<br>', $mes), ['total' => $_total, 'offset' => $offset + $limit, 'iter' => $iter]);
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
	private function upd_res($item = [])
	{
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
		$id = $_res->get('id');
		unset($_res);
		return $id; 
	}
	private function getImage($part) {
		if ($part['picture'] != null) {
			$img_url = $part['picture'];
		} else {
			return '/assets/images/none.gif';
		}

		$name_img = basename($img_url);
		$path_img = $this->modx->zq->create_fold('colorimg/');
		$path_img_full = MODX_BASE_PATH.$path_img.$name_img;
		if (!file_exists($path_img_full)) {
			$file = file_get_contents($img_url);
			file_put_contents($path_img_full, $file);
		}
		return $path_img.$name_img;
	}
}

return 'doImportTransColorsProcessor';