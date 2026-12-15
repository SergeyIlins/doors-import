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

        // Accept a camelCase producer variant as a compatibility fallback.
        if (!isset($data['attribute_values']) && isset($data['attributeValues']) && is_array($data['attributeValues'])) {
            $data['attribute_values'] = $data['attributeValues'];
            $warnings[] = 'Found attributeValues; normalized to attribute_values.';
        }
        if (!empty($errors)) {
            throw new RuntimeException('Feed validation failed: ' . implode('; ', $errors));
        }
        if (count($data['products']) < 1) {
            throw new RuntimeException('Feed contains no products. Previous staging snapshot was not changed.');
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
            if (isset($product['modules']) && is_array($product['modules'])) {
                foreach ($product['modules'] as $relationIndex => $module) {
                    if (!is_array($module) || !isset($module['id']) || !is_numeric($module['id'])) {
                        $errors[] = 'Product ' . $id . ': modules[' . $relationIndex . '] has no valid id.';
                        continue;
                    }
                    if (isset($module['quantity']) && $module['quantity'] !== '' && !is_numeric($module['quantity'])) {
                        $errors[] = 'Product ' . $id . ': modules[' . $relationIndex . '] quantity is not numeric.';
                    }
                    if (isset($module['position']) && $module['position'] !== '' && !is_numeric($module['position'])) {
                        $errors[] = 'Product ' . $id . ': modules[' . $relationIndex . '] position is not numeric.';
                    }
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
