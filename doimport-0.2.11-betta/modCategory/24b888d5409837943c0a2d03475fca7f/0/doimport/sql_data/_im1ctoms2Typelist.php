<?php 
/**
 *
 * @example array
 * [
 * 	//имя таблицы из модели
 * 	'model_name' => 'string', 
 * 	// ключ для проверки уникальности
 * 	'unic_key'   => string ''||array ['str','str'], 
 *  // массив массивов строк array[array['field_name' = > 'field_value']]
 * 	'rows'       => array[array['field_name' = > 'field_value',],]
 * ]
 * 
 * @name im1ctoms2Typelist
 * @desc таблица видов настроек
 *  
*/
return [
	'model_name' => 'im1ctoms2Typelist',
	'unic_key'   => 'type_name',
	'rows'       => [
		[
			'type_name' => 'file_parts',
			'type_desc' => 'Файл товаров',
		],
		[
			'type_name' => 'file_offers',
			'type_desc' => 'Файл предложений',
		],
		[
			'type_name' => 'msProduct',
			'type_desc' => 'Поле MS2',
		],
		[
			'type_name' => 'ftv',
			'type_desc' => 'Поле TV',
		],
		[
			'type_name' => 'set_cat',
			'type_desc' => 'Родительский каталог',
		],
		[
			'type_name' => 'primar_tv',
			'type_desc' => 'Поле для UUID 1С',
		],
	],
];