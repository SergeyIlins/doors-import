<?php
/**
 * Structural validator for the documented Mebel.com JSON feed.
 * Keeps supplier IDs and product relationships intact.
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

        $productIds = array();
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
            }

            foreach (array('categories' => 'category', 'properties' => 'property', 'attributes' => 'attribute') as $relationKey => $relationType) {
                foreach (isset($product[$relationKey]) && is_array($product[$relationKey]) ? $product[$relationKey] : array() as $relationIndex => $relation) {
                    if (!is_array($relation) || !isset($relation['id']) || !is_numeric($relation['id'])) {
                        $errors[] = 'Product ' . $id . ': ' . $relationKey . '[' . $relationIndex . '] has no valid id.';
                        continue;
                    }
                    if ($relationType !== 'category' && (!isset($relation['value_id']) || !is_numeric($relation['value_id']))) {
                        $errors[] = 'Product ' . $id . ': ' . $relationKey . '[' . $relationIndex . '] has no valid value_id.';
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

        $missingModuleRefs = 0;
        $missingOptionRefs = 0;
        foreach ($data['products'] as $product) {
            foreach (isset($product['modules']) && is_array($product['modules']) ? $product['modules'] : array() as $module) {
                if (!isset($productIds[(string)(int)$module['id']])) {
                    $missingModuleRefs++;
                }
            }
            if (!empty($product['option_to']) && !isset($productIds[(string)(int)$product['option_to']])) {
                $missingOptionRefs++;
            }
        }
        if ($missingModuleRefs) {
            $warnings[] = $missingModuleRefs . ' module references point to product IDs absent from this feed; IDs were retained.';
        }
        if ($missingOptionRefs) {
            $warnings[] = $missingOptionRefs . ' option_to references point to product IDs absent from this feed; IDs were retained.';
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
            ),
        );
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
