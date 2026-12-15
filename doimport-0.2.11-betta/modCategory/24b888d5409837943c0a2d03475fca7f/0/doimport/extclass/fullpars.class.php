<?php

class FullPars
{
	public $parts;
	public $cats = [];
	// public $color_groups = [];
	// public $colors = [];
	// public $glasses = [];
	// public $accessory_groups = [];
	// public $properties = [];
	// public $property_values = [];
	// public $attributes = [];
	// public $attribute_values = [];
	// public $trademarks = [];
	private $modx;

	public function __construct($modx, $json)
	{
		$this->modx = $modx;
		$this->parts = json_decode($json, true);
		// $this->attribute_values = $this->parts['attribute_values'];
		// print_r($this->parts);
		$this->get_cats();
		// $this->color_groups();
		// $this->colors();
		// $this->glasses();
		// $this->accessory_groups();
		// $this->properties();
		// $this->property_values();
		// $this->attributes();
		// $this->trademarks();
	}
	
	// категории
	public function get_cats() {
		foreach ($this->parts['categories'] as $key => $C) {
			$this->cats[] = [
				'ext_id'     => $C['id'],
				'ext_parent' => $C['parent_id'],
				'catname'    => $C['title'],
				// 'active'     => 1,
			];
		}
	}

	function getTrademark($id) {
		foreach ($this->parts['trademarks'] as $key => $P) {
			if ($P['id'] == $id) {
				return $P['title'];
			}
		}
	}

	/*
	public function color_groups() {
		foreach ($this->parts['color_groups'] as $key => $C) {
			$this->color_groups[] = [
				'opt_type'    => 'color_groups',
				'ext_id'     => $C['id'],
				'ext_parent' => $C['parent_id'],
				'opt_name'   => $C['title'],
				'opt_poz'    => $C['position'],
				'active'     => 1,
			];
		}
	}
	public function colors() {
		foreach ($this->parts['colors'] as $key => $C) {
			$this->colors[] = [
				'opt_type'   => 'colors',
				'ext_id'     => $C['id'],
				'ext_parent' => $C['color_group_id'],
				'opt_name'   => $C['title'],
				'opt_more'   => $C['picture'],
				'opt_poz'    => $C['position'],
				'active'     => 1,
			];
		}
	}
	public function glasses() {
		foreach ($this->parts['glasses'] as $key => $C) {
			$this->glasses[] = [
				'opt_type'   => 'glasses',
				'ext_id'     => $C['id'],
				'opt_name'   => $C['title'],
				'active'     => 1,
			];
		}
	}
	public function accessory_groups() {
		foreach ($this->parts['accessory_groups'] as $key => $C) {
			$this->accessory_groups[] = [
				'opt_type'   => 'accessory_groups',
				'ext_id'     => $C['id'],
				'opt_name'   => $C['title'],
				'active'     => 1,
			];
		}
	}
	public function properties() {
		foreach ($this->parts['properties'] as $key => $C) {
			$this->properties[] = [
				'opt_type'   => 'properties',
				'ext_id'     => $C['id'],
				'opt_name'   => $C['title'],
				'opt_more'   => $C['is_accessory'],
				'opt_poz'    => $C['position'],
				'active'     => 1,
			];
		}
	}
	public function property_values() {
		foreach ($this->parts['property_values'] as $key => $C) {
			$this->property_values[] = [
				'opt_type'   => 'property_values',
				'ext_id'     => $C['id'],
				'ext_parent' => $C['property_id'],
				'opt_name'   => $C['title'],
				'opt_more'   => $C['product_id'],
				// 'opt_poz'    => $C['position'],
				'active'     => 1,
			];
		}
	}
	public function attributes() {
		foreach ($this->parts['attributes'] as $key => $C) {
			$this->attributes[] = [
				'opt_type'   => 'attributes',
				'ext_id'     => $C['id'],
				// 'ext_parent' => $C['property_id'],
				'opt_name'   => $C['title'],
				// 'opt_more'   => $C['product_id'],
				'opt_poz'    => $C['position'],
				'active'     => 1,
			];
		}
	}
	public function trademarks() {
		foreach ($this->parts['trademarks'] as $key => $C) {
			$this->trademarks[] = [
				'opt_type'   => 'trademarks',
				'ext_id'     => $C['id'],
				// 'ext_parent' => $C['property_id'],
				'opt_name'   => $C['title'],
				'opt_more'   => $C['picture'],
				// 'opt_poz'    => $C['position'],
				'active'     => 1,
			];
		}
	}*/
	// @DEPR
	// function _opt_list(){
	// 	foreach ($this->parts['КоммерческаяИнформация']['Классификатор']['Свойства']['Свойство'] as $key => $val) {
	// 		if (is_array($val['ВариантыЗначений'])) {
	// 			$this->options = array_merge($this->options, $this->_perebor_opt($val['ВариантыЗначений']['Справочник'], $val['Наименование']));
	// 		} else {
	// 			$this->options[] = [
	// 				'Наименование' => $val['Наименование'],
	// 				'ИдЗначения'   => $val['Ид'],
	// 			];
	// 		}
	// 	}
	// }

	// КоммерческаяИнформация ► Классификатор ► Свойства ► Свойство ► 
	/*function opt_db_list() {
		foreach ($this->parts['КоммерческаяИнформация']['Классификатор']['Свойства']['Свойство'] as $key => $val) {
			if (is_array($val['ВариантыЗначений'])) {
				$this->options[] = [
					'uid'         => $val['Ид'],
					'list_val'    => $val['Наименование'],
					'list_parent' => '',
				];
				$this->_perebor_opt($val['ВариантыЗначений']['Справочник'], $val['Ид']);
			} else {
				$this->options[] = [
					'uid'         => $val['Ид'],
					'list_val'    => $val['Наименование'],
					'list_parent' => '',
				];
			}
		}
	}
	function _perebor_opt($_opt, $_opt_uid){
		foreach ($_opt as $okey => $O) {
			$this->options[] = [
				'uid'         => $O['ИдЗначения'],
				'list_val'    => $O['Значение'],
				'list_parent' => $_opt_uid,
			];
		}
	}

	// КоммерческаяИнформация ► Классификатор ► Группы ► Группа ► 
	function group_db_list() {
		foreach ($this->parts['КоммерческаяИнформация']['Классификатор']['Группы']['Группа'] as $key => $val) {
			if (is_array($val['Группы'])) {
				$this->groups[] = [
					'uid'         => $val['Ид'],
					'list_val'    => $val['Наименование'],
					'list_parent' => '',
				];
				$this->_perebor_group($val['Группы']['Группа'], $val['Ид']);
			} else {
				$this->groups[] = [
					'uid'         => $val['Ид'],
					'list_val'    => $val['Наименование'],
					'list_parent' => '',
				];
			}
		}
	}


	function _perebor_group($_opt, $_gr_uid){
		$result = [];
		foreach ($_opt as $okey => $O) {
			$this->groups[] = [
				'uid'         => $O['Ид'],
				'list_val'    => $O['Наименование'],
				'list_parent' => $_gr_uid,
			];
		}
		// return $result;
	}
	// @DEP
	// public function getPartsOld($_arr) {
	// 	$result = [];
	// 	foreach ($_arr as $key => $A) {
	// 		foreach ($this->options as $okey => $O) {
	// 			if ($O['ИдЗначения'] == $A['Ид']) {
	// 				$result[str_replace(' ', '', $O['Наименование'])][] = $A['Значение'];
	// 				// if (count($result[str_replace(' ', '', $O['Наименование'])])>1) {
	// 				// 	print_r($result[str_replace(' ', '', $O['Наименование'])]);
	// 				// }
	// 			}
	// 			if ($O['ИдЗначения'] == $A['Значение']) {
	// 				$result[str_replace(' ', '', $O['Наименование'])][] = $O['Значение'];
	// 				// if (count($result[str_replace(' ', '', $O['Наименование'])])>1) {
	// 				// 	print_r($result[str_replace(' ', '', $O['Наименование'])]);
	// 				// }
	// 			}
	// 		}
	// 	}
	// 	return $result;
	// }
	// КоммерческаяИнформация ► Каталог ► Товары ► Товар
	public function getParts() {
		$result = [];
		foreach ($this->parts['КоммерческаяИнформация']['Каталог']['Товары']['Товар'] as $key => $val) {
			$result[] = [
				'uid'      => $val['Ид'],
				'article'  => $val['Артикул'],
				'shtrih'   => $val['Штрихкод'],
				'part_name'=> $val['Наименование'],
				'unit'     => $val['БазоваяЕдиница']['@attributes']['НаименованиеПолное'],
				'desc'     => $val['Описание'],
				'ext_opt'  => $this->_pebor_ext_opt($val['ЗначенияСвойств']['ЗначенияСвойства']),
				'gr_uid'   => $val['Группы']['Ид'],
				'images'   => $val['Картинка'],
			];
		}
		return $result;
	}

	private function _pebor_ext_opt($_arr) 
	{
		$result = [];
		foreach ($_arr as $okey => $A) {
			$result[] = $this->_perebor_set($A);
		}
		return $result;
	}
	// Поиск названия значения и значения у товара
	private function _perebor_set($A) {
		$result = [];
		foreach ($this->options as $key => $opt) {
			if ($opt['uid'] == $A['Ид']) {
				$result['name']  = $opt['list_val'];
			}
			if ($opt['uid'] == $A['Значение']) {
				$result['val']  = $opt['list_val'];
			}
		}
		if (empty($result['val'])) {
			$result['val'] = $A['Значение'];
		}
		return $result;
	}*/

	private function f_clear_phone($phone) {
		$bad_simbol = array("8 (", "+7(", "+7 (", "8(", "(", ")", "-", "_", " ", "+7", "*");
		$result = str_replace($bad_simbol, "", $phone);
		$result = preg_replace("/[^,.0-9]/", '', $result);
		$result = substr($result, -10);
		return $result;
	}
}