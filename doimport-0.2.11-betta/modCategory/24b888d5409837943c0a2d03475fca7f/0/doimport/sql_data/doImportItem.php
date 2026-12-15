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
	'model_name' => 'doImportItem',
	'unic_key'   => ['type','name'],
	'rows'       => [
		[
			'type' => 'file_name',
			'name' => 'Файл товаров',
			'itvalue' => 'doors.nn.json',
			'description' => 'Сюда вставляем имя файла товара для импорта',
		],
        [
            'type' => 'key_tv',
            'name' => 'TV ключ',
            'itvalue' => 'artikul',
            'description' => 'Поле для сравнения',
        ],
        [
            'type' => 'aces_parent',
            'name' => 'Родитель аксесуаров',
            'itvalue' => '10948',
            'description' => '',
        ],
        [
            'type' => 'aces_parent_korob',
            'name' => 'Родитель Коробки',
            'itvalue' => '32730',
            'description' => '',
        ],
        [
            'type' => 'aces_parent_korob_mnoj',
            'name' => 'Множитель Коробки',
            'itvalue' => '2.5',
            'description' => '',
        ],
        [
            'type' => 'aces_parent_nalich',
            'name' => 'Родитель Наличники',
            'itvalue' => '32731',
            'description' => '',
        ],
        [
            'type' => 'aces_parent_nalich_mnoj',
            'name' => 'Множитель Наличники',
            'itvalue' => '2.5',
            'description' => '',
        ],
        [
            'type' => 'aces_coef',
            'name' => 'Коэф. аксесуара',
            'itvalue' => '100',
            'description' => '',
        ],
        [
            'type' => 'color_parent',
            'name' => 'Родитель цветв',
            'itvalue' => '16274',
            'description' => '',
        ],
        [
            'type' => 'marge_parent',
            'name' => 'Родитель для склейки',
            'itvalue' => '320,333',
            'description' => 'Указывае родителя категории в которой нужно склеить картинки',
        ],
	],
];