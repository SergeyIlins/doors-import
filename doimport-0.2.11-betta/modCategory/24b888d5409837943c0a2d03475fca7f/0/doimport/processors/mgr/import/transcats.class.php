<?php
set_time_limit(600);
class doImportTransCatsProcessor  extends modProcessor
{
	private $prim;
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
		$cats = $this->modx->getCollection(
			'doimportCats',
			[
				'active' => 1
			]
		);
		if ($cats == null) {
			return $this->failure('Нет категорий для переноса');
		}
		$key_tv = $this->modx->getObject(
			'doImportItem',
			[
				'type' => 'key_tv',
				'active' => 1
			]
		);
		if ($key_tv == null) {
			return $this->failure('Не настроен TV для внешнего индекса');
		}
		// TV для сравнения
		$this->prim = $key_tv->get('itvalue');
		$this->prim_id = $this->modx->getObject('modTemplateVar', ['name' => $this->prim ])->get('id');


		//// окончание проверки

		// Общий массив сообщений
		$mes = [];
		foreach ($cats as $key => $C) {
			$_cat = $C->toArray();
			if ($_cat['ext_parent'] == null) {
				$parent_id = 0;
			}
			if ($_cat['ext_parent'] != null) {
				$parent_id_tv = $this->modx->getObject('modTemplateVarResource', [ 'tmplvarid' => $this->prim_id, 'value' => $_cat['ext_parent'] ]);
				if ($parent_id_tv == null) {
					$this->cat_cont++;
					continue;
				}
				$parent_id = $parent_id_tv->get('contentid');
			}
			$_cat_data = [
				'class_key'     => 'CollectionContainer',
				'template'      => 2,
				'show_in_tree'  => 1,
				'published'     => 1,
				'pagetitle'     => $_cat['catname'],
				'alias'         => $_cat['ext_id'].'-'.$this->getAlias($_cat['catname']),
				'parent'        => $parent_id,
				'context_key'   => 'web',
			];
			// поиск значения в ТВ
			$res_id_tv = $this->modx->getObject('modTemplateVarResource', [ 'tmplvarid' => $this->prim_id, 'value' => $_cat['ext_id'] ]);
			// если не нашли в тв
			if ($res_id_tv == null) {
				// ищем по заголовку
				$res = $this->modx->getObject('modResource', ['pagetitle' => $_cat['catname'] ]);
				if ($res == null) {
					$res_id = $this->add_item($_cat_data);
				} else {
					$_cat_data['id'] = $res->get('id');
					$res_id = $res->get('id');
					$this->upd_item($_cat_data);
				}
			} else {
				$_cat_data['id'] = $res_id_tv->get('contentid');
				$res_id = $res_id_tv->get('contentid');
				$this->upd_item($_cat_data);
			}
			if ($res == null) {
				$res = $this->modx->getObject('modResource', ['id' => $res_id ]);
			}
			// TODO нужно понять что еще нужно обновить
			$res->setTVValue($this->prim, $_cat['ext_id']);
			$res->save();
		}
		$mes[] = '[категория] Добавлено ('.$this->cat_add.') Обновлено ('.$this->cat_upd.') Пропущено ('.$this->cat_cont.')';
		// attribute_value
		

		$this->modx->cacheManager->refresh();
		return $this->success(implode('<br>', $mes), []);
	}

	private function add_item($item = [])
	{
		$group = $this->modx->runProcessor('resource/create', $item);
		$this->cat_add++;
		return $group->response['object']['id']; 
	}
	
	private function upd_item($item = [])
	{
		$group = $this->modx->runProcessor('resource/update', $item);
		$this->cat_upd++;
		return $group->response['object']['id']; 
	}
}

return 'doImportTransCatsProcessor';