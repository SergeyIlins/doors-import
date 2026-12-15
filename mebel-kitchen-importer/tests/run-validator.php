<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
require_once $root . '/core/components/kitchenimport/model/kitchenimport/feed/validator.class.php';

$fixture = $root . '/tests/fixtures/minimal-feed.json';
$data = json_decode(file_get_contents($fixture), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    throw new RuntimeException('Fixture JSON error: ' . json_last_error_msg());
}

$validator = new KitchenImportFeedValidator();
$result = $validator->validate($data);

$expected = array(
    'products' => 4,
    'modules_flagged' => 2,
    'module_links' => 2,
    'option_products' => 1,
    'product_category_links' => 2,
);
foreach ($expected as $key => $value) {
    if ($result['stats'][$key] !== $value) {
        throw new RuntimeException('Unexpected ' . $key . ': ' . $result['stats'][$key]);
    }
}

/* Verify that a producer using attributeValues is not silently discarded. */
$camelCaseData = $data;
$camelCaseData['attributeValues'] = $camelCaseData['attribute_values'];
unset($camelCaseData['attribute_values']);
$camelResult = $validator->validate($camelCaseData);
if ($camelResult['stats']['attribute_values'] !== count($data['attribute_values'])) {
    throw new RuntimeException('attributeValues compatibility alias was not normalized.');
}

/* Verify that a malformed module relation fails validation. */
$invalidData = $data;
$invalidData['products'][0]['modules'][0]['quantity'] = 'not-a-number';
$failedAsExpected = false;
try {
    $validator->validate($invalidData);
} catch (RuntimeException $e) {
    $failedAsExpected = (strpos($e->getMessage(), 'quantity is not numeric') !== false);
}
if (!$failedAsExpected) {
    throw new RuntimeException('Malformed module quantity was not rejected.');
}

echo 'OK: feed validation fixture passed.' . PHP_EOL;
echo json_encode($result['stats'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
echo 'OK: attributeValues alias and malformed module checks passed.' . PHP_EOL;
