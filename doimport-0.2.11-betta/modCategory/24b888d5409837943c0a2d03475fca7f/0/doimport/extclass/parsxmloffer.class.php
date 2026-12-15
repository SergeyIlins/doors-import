<?php

class ParsXMLOffer
{
	public $offers;
	public $options = [];
	public $groups = [];
	private $modx;

	public function __construct($modx, $offers = [])
	{
		$this->modx = $modx;
		$this->parts = $offers;
		$this->opt_db_list();
		// $this->group_db_list();
	}
	

	// @DEPR
	/*function _opt_list(){
		foreach ($this->parts['КоммерческаяИнформация']['Классификатор']['Свойства']['Свойство'] as $key => $val) {
			if (is_array($val['ВариантыЗначений'])) {
				$this->options = array_merge($this->options, $this->_perebor_opt($val['ВариантыЗначений']['Справочник'], $val['Наименование']));
			} else {
				$this->options[] = [
					'Наименование' => $val['Наименование'],
					'ИдЗначения'   => $val['Ид'],
				];
			}
		}
	}*/

	// КоммерческаяИнформация ► ПакетПредложений ► ТипыЦен ► ТипЦены
	function opt_db_list() {
		foreach ($this->parts['КоммерческаяИнформация']['ПакетПредложений']['ТипыЦен'] as $key => $val) {
			$this->options[] = [
				'uid'         => $val['Ид'],
				'list_val'    => $val['Наименование']
			];
		}
	}

	// КоммерческаяИнформация ► ПакетПредложений ► Предложения ► Предложение ► 
	public function getOffers() {
		$result = [];
		foreach ($this->parts['КоммерческаяИнформация']['ПакетПредложений']['Предложения']['Предложение'] as $key => $val) {
			$result[] = [
				'uid'      => $val['Ид'],
				'count'    => $val['Количество'],
				'price'    => $val['Цены']['Цена']['ЦенаЗаЕдиницу'],
			];
		}
		return $result;
	}
}