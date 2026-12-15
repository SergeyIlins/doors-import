<?php
error_reporting(E_ALL);
ini_set('display_errors','1');

$root=dirname(__DIR__);
require_once $root.'/core/components/kitchenimport/model/kitchenimport/feed/validator.class.php';
$data=json_decode(file_get_contents($root.'/tests/fixtures/minimal-feed.json'),true);
if (json_last_error()!==JSON_ERROR_NONE) {
    fwrite(STDERR,'Fixture JSON error: '.json_last_error_msg().PHP_EOL);
    exit(1);
}
$result=(new KitchenImportFeedValidator())->validate($data);
$expected=array('products'=>4,'modules_flagged'=>2,'module_links'=>2,'option_products'=>1,'product_category_links'=>2);
foreach ($expected as $key=>$value) {
    if ($result['stats'][$key]!==$value) {
        throw new RuntimeException('Unexpected '.$key.': '.$result['stats'][$key]);
    }
}
echo 'OK: feed validation fixture passed.'.PHP_EOL;
echo json_encode($result['stats'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
