<?php

class ParsXML
{
	public $parts;
	public $options = [];
	public $groups = [];
	private $modx;

	public function __construct($modx, $parts = [])
	{
		$this->modx = $modx;
		$this->parts = $parts;
		$this->opt_db_list();
		$this->group_db_list();
	}
	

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
	function opt_db_list() {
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
	}

	private function f_clear_phone($phone) {
		$bad_simbol = array("8 (", "+7(", "+7 (", "8(", "(", ")", "-", "_", " ", "+7", "*");
		$result = str_replace($bad_simbol, "", $phone);
		$result = preg_replace("/[^,.0-9]/", '', $result);
		$result = substr($result, -10);
		return $result;
	}
}