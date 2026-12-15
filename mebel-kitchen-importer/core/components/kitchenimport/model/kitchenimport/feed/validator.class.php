<?php
/**
 * Structural and referential validation for the documented Mebel.com JSON feed.
 * Missing references are reported, but original supplier IDs are preserved.
 */
class KitchenImportFeedValidator
{
    private $arrayKeys = array(
        'categories','color_groups','colors','trademarks','properties',
        'property_values','attributes','attribute_values','products'
    );

    public function validate($data)
    {
        if (!is_array($data)) {
            throw new RuntimeException('JSON root must be an object.');
        }

        $errors = array();
        $warnings = array();

        /* The published schema uses snake_case; accept camelCase too. */
        if (!array_key_exists('attribute_values', $data) &&
            isset($data['attributeValues']) && is_array($data['attributeValues'])) {
            $data['attribute_values'] = $data['attributeValues'];
            $warnings[] = 'Found attributeValues; normalized to attribute_values.';
        }

        foreach ($this->arrayKeys as $key) {
            if (!array_key_exists($key, $data)) {
                if ($key === 'products' || $key === 'categories') {
                    $errors[] = 'Required root array is missing: ' . $key;
                } else {
                    $data[$key] = array();
                    $warnings[] = 'Optional root array is missing and was treated as empty: ' . $key;
                }
            } elseif (!is_array($data[$key])) {
                $errors[] = 'Root element must be an array: ' . $key;
            }
        }

        if (!empty($errors)) {
            throw new RuntimeException('Feed validation failed: ' . implode('; ', $errors));
        }
        if (count($data['products']) < 1) {
            throw new RuntimeException('Feed contains no products. Previous staging snapshot was not changed.');
        }

        foreach (array('categories','color_groups','colors','trademarks','properties','property_values','attributes','attribute_values') as $listName) {
            foreach ($data[$listName] as $index => $item) {
                if (!is_array($item) || !isset($item['id']) || !is_numeric($item['id']) || (int)$item['id'] <= 0) {
                    $errors[] = $listName . '[' . $index . '] has no valid positive id.';
                }
            }
        }
        foreach ($data['property_values'] as $index => $value) {
            if (!isset($value['property_id']) || !is_numeric($value['property_id'])) {
                $errors[] = 'property_values[' . $index . '] has no valid property_id.';
            }
        }
        foreach ($data['attribute_values'] as $index => $value) {
            if (!isset($value['attribute_id']) || !is_numeric($value['attribute_id'])) {
                $errors[] = 'attribute_values[' . $index . '] has no valid attribute_id.';
            }
        }
        if (!empty($errors)) {
            throw new RuntimeException('Feed validation failed: ' . implode('; ', $errors));
        }

        $ids = array();
        foreach (array('categories','colors','trademarks','properties','property_values','attributes','attribute_values') as $listName) {
            $ids[$listName] = $this->indexIds($data[$listName]);
        }

        $productIds = array();
        $productsById = array();
        foreach ($data['products'] as $index => $product) {
            if (!is_array($product)) {
                $errors[] = 'products[' . $index . '] must be an object.';
                continue;
            }
            if (!isset($product['id']) || !is_numeric($product['id']) || (int)$product['id'] <= 0) {
                $errors[] = 'products[' . $index . '] has no valid positive id.';
                continue;
            }

            $id = (string)(int)$product['id'];
            if (isset($productIds[$id])) {
                $errors[] = 'Duplicate product id: ' . $id;
            }
            $productIds[$id] = true;
            $productsById[$id] = $product;

            foreach (array('modules','categories','properties','attributes','analogs') as $relationKey) {
                if (isset($product[$relationKey]) && !is_array($product[$relationKey])) {
                    $errors[] = 'Product ' . $id . ': ' . $relationKey . ' must be an array when present.';
                }
            }
            if (isset($product['option_to']) && $product['option_to'] !== null && $product['option_to'] !== '' &&
                !is_numeric($product['option_to'])) {
                $errors[] = 'Product ' . $id . ': option_to must be a numeric product ID.';
            }

            foreach (isset($product['modules']) && is_array($product['modules']) ? $product['modules'] : array() as $relationIndex => $module) {
                if (!is_array($module) || !isset($module['id']) || !is_numeric($module['id'])) {
                    $errors[] = 'Product ' . $id . ': modules[' . $relationIndex . '] has no valid id.';
                    continue;
                }
                foreach (array('quantity','position') as $numericField) {
                    if (isset($module[$numericField]) && $module[$numericField] !== '' && !is_numeric($module[$numericField])) {
                        $errors[] = 'Product ' . $id . ': modules[' . $relationIndex . '] ' . $numericField . ' is not numeric.';
                    }
                }
                if (isset($module['quantity']) && is_numeric($module['quantity']) && (float)$module['quantity'] <= 0) {
                    $errors[] = 'Product ' . $id . ': modules[' . $relationIndex . '] quantity must be greater than zero.';
                }
            }

            foreach (isset($product['categories']) && is_array($product['categories']) ? $product['categories'] : array() as $relationIndex => $category) {
                if (!is_array($category) || !isset($category['id']) || !is_numeric($category['id'])) {
                    $errors[] = 'Product ' . $id . ': categories[' . $relationIndex . '] has no valid id.';
                }
            }

            foreach (array('properties','attributes') as $relationKey) {
                foreach (isset($product[$relationKey]) && is_array($product[$relationKey]) ? $product[$relationKey] : array() as $relationIndex => $relation) {
                    if (!is_array($relation) || !isset($relation['id']) || !is_numeric($relation['id']) ||
                        !isset($relation['value_id']) || !is_numeric($relation['value_id'])) {
                        $errors[] = 'Product ' . $id . ': ' . $relationKey . '[' . $relationIndex . '] must contain numeric id and value_id.';
                    }
                }
            }

            foreach (isset($product['analogs']) && is_array($product['analogs']) ? $product['analogs'] : array() as $relationIndex => $analog) {
                $analogId = is_array($analog) && isset($analog['id']) ? $analog['id'] : $analog;
                if (!is_numeric($analogId)) {
                    $errors[] = 'Product ' . $id . ': analogs[' . $relationIndex . '] has no valid product id.';
                }
            }
        }

        if (!empty($errors)) {
            throw new RuntimeException('Feed validation failed: ' . implode('; ', $errors));
        }

        $missing = array(
            'module' => 0,
            'option' => 0,
            'analog' => 0,
            'category' => 0,
            'color' => 0,
            'trademark' => 0,
            'property' => 0,
            'property_value' => 0,
            'attribute' => 0,
            'attribute_value' => 0,
            'property_value_owner' => 0,
            'attribute_value_owner' => 0,
            'module_flag' => 0,
        );

        foreach ($data['products'] as $product) {
            $productId = (string)(int)$product['id'];

            if (!empty($product['category_id']) && !isset($ids['categories'][(string)(int)$product['category_id']])) {
                $missing['category']++;
            }
            if (!empty($product['color_id']) && !isset($ids['colors'][(string)(int)$product['color_id']])) {
                $missing['color']++;
            }
            if (!empty($product['trademark_id']) && !isset($ids['trademarks'][(string)(int)$product['trademark_id']])) {
                $missing['trademark']++;
            }

            foreach (isset($product['modules']) && is_array($product['modules']) ? $product['modules'] : array() as $module) {
                $moduleId = (string)(int)$module['id'];
                if (!isset($productIds[$moduleId])) {
                    $missing['module']++;
                } elseif (empty($productsById[$moduleId]['is_module'])) {
                    $missing['module_flag']++;
                }
            }

            if (!empty($product['option_to']) && !isset($productIds[(string)(int)$product['option_to']])) {
                $missing['option']++;
            }

            foreach (isset($product['analogs']) && is_array($product['analogs']) ? $product['analogs'] : array() as $analog) {
                $analogId = is_array($analog) && isset($analog['id']) ? $analog['id'] : $analog;
                if (!isset($productIds[(string)(int)$analogId])) {
                    $missing['analog']++;
                }
            }

            foreach (isset($product['categories']) && is_array($product['categories']) ? $product['categories'] : array() as $category) {
                if (!isset($ids['categories'][(string)(int)$category['id']])) {
                    $missing['category']++;
                }
            }

            foreach (isset($product['properties']) && is_array($product['properties']) ? $product['properties'] : array() as $property) {
                $propertyId = (string)(int)$property['id'];
                $valueId = (string)(int)$property['value_id'];
                if (!isset($ids['properties'][$propertyId])) {
                    $missing['property']++;
                }
                if (!isset($ids['property_values'][$valueId])) {
                    $missing['property_value']++;
                } elseif ((string)(int)$data['property_values'][$ids['property_values'][$valueId]]['property_id'] !== $propertyId) {
                    $missing['property_value_owner']++;
                }
            }

            foreach (isset($product['attributes']) && is_array($product['attributes']) ? $product['attributes'] : array() as $attribute) {
                $attributeId = (string)(int)$attribute['id'];
                $valueId = (string)(int)$attribute['value_id'];
                if (!isset($ids['attributes'][$attributeId])) {
                    $missing['attribute']++;
                }
                if (!isset($ids['attribute_values'][$valueId])) {
                    $missing['attribute_value']++;
                } elseif ((string)(int)$data['attribute_values'][$ids['attribute_values'][$valueId]]['attribute_id'] !== $attributeId) {
                    $missing['attribute_value_owner']++;
                }
            }
        }

        $warningLabels = array(
            'module' => 'module references point to product IDs absent from this feed',
            'module_flag' => 'module references point to products not marked is_module',
            'option' => 'option_to references point to product IDs absent from this feed',
            'analog' => 'analog references point to product IDs absent from this feed',
            'category' => 'product category references are missing from the categories dictionary',
            'color' => 'product color_id references are missing from the colors dictionary',
            'trademark' => 'product trademark_id references are missing from the trademarks dictionary',
            'property' => 'product property IDs are missing from the properties dictionary',
            'property_value' => 'product property value IDs are missing from the property_values dictionary',
            'property_value_owner' => 'property values belong to a different property ID',
            'attribute' => 'product attribute IDs are missing from the attributes dictionary',
            'attribute_value' => 'product attribute value IDs are missing from the attribute_values dictionary',
            'attribute_value_owner' => 'attribute values belong to a different attribute ID',
        );
        foreach ($warningLabels as $key => $label) {
            if ($missing[$key] > 0) {
                $warnings[] = $missing[$key] . ' ' . $label . '. Original IDs were retained.';
            }
        }

        return array(
            'data' => $data,
            'warnings' => $warnings,
            'stats' => array(
                'categories' => count($data['categories']),
                'color_groups' => count($data['color_groups']),
                'colors' => count($data['colors']),
                'trademarks' => count($data['trademarks']),
                'properties' => count($data['properties']),
                'property_values' => count($data['property_values']),
                'attributes' => count($data['attributes']),
                'attribute_values' => count($data['attribute_values']),
                'products' => count($data['products']),
                'modules_flagged' => $this->countFlagged($data['products'], 'is_module'),
                'option_products' => $this->countNonEmpty($data['products'], 'option_to'),
                'module_links' => $this->countRelations($data['products'], 'modules'),
                'product_category_links' => $this->countRelations($data['products'], 'categories'),
                'module_refs_missing' => $missing['module'],
                'module_refs_not_flagged' => $missing['module_flag'],
                'option_refs_missing' => $missing['option'],
                'analog_refs_missing' => $missing['analog'],
                'category_refs_missing' => $missing['category'],
                'color_refs_missing' => $missing['color'],
                'trademark_refs_missing' => $missing['trademark'],
                'property_refs_missing' => $missing['property'] + $missing['property_value'] + $missing['property_value_owner'],
                'attribute_refs_missing' => $missing['attribute'] + $missing['attribute_value'] + $missing['attribute_value_owner'],
            ),
        );
    }

    private function indexIds($rows)
    {
        $ids = array();
        foreach ($rows as $index => $row) {
            if (isset($row['id']) && is_numeric($row['id'])) {
                $ids[(string)(int)$row['id']] = $index;
            }
        }
        return $ids;
    }

    private function countFlagged($products, $field)
    {
        $count = 0;
        foreach ($products as $product) {
            if (!empty($product[$field])) { $count++; }
        }
        return $count;
    }

    private function countNonEmpty($products, $field)
    {
        $count = 0;
        foreach ($products as $product) {
            if (!empty($product[$field])) { $count++; }
        }
        return $count;
    }

    private function countRelations($products, $field)
    {
        $count = 0;
        foreach ($products as $product) {
            if (isset($product[$field]) && is_array($product[$field])) {
                $count += count($product[$field]);
            }
        }
        return $count;
    }
}
