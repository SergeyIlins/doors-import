<?php

$data = @file_get_contents('https://dveri.com/export/json/moskva');
if ($data) {
    $data = json_decode($data);

    //Заменяем порядковые индексы элементов на id элементов для быстрого доступа
    $categories = keyById($data->categories);
    $colors = keyById($data->colors);
    $glasses = keyById($data->glasses);
    $accessoryGroups = keyById($data->accessory_groups);
    $properties = keyById($data->properties);
    $propertyValues = keyById($data->property_values);
    $trademarks = keyById($data->trademarks);

    //Группируем элементы по свойству accessory_group_id элементов
    $accessories = groupBy($data->accessories, 'accessory_group_id');

    foreach ($data->products as $product) {
        //Обычное значение
        $vendorCode = $product->vendor_code;

        //Значение через идентификатор
        $color = $colors[$product->color_id] ?? null;
        if ($color) {
            $colorTitle = $color->title;
        }

        //Значение через сгруппированный идентификатор
        $productAccessories = $accessories[$product->accessory_group_id] ?? null;
        if ($productAccessories) {
            foreach ($productAccessories as $productAccessory) {
                //
            }
        }

        foreach ($product->properties as $property) {
            $productProperty = $properties[$property->id];
            $productPropertyValue = $propertyValues[$property->value_id];
        }
    }
}

/**
 * Заменяет порядковые индексы элемента на id элемента
 * @param $array
 * @return array
 */
function keyById($array)
{
    return array_column($array, null, 'id');
}

/**
 * Группирует элементы по свойству элемента
 * @param $array
 * @param $key
 * @return array
 */
function groupBy($array, $key)
{
    $result = [];
    foreach ($array as $value) {
        $result[$value->$key][] = $value;
    }
    return $result;
}
