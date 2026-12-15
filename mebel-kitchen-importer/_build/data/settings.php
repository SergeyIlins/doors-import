<?php
/**
 * Defaults are added on installation; existing values are preserved on upgrade.
 */
return array(
    array('key' => 'kitchenimport_feed_url', 'value' => 'https://mebel.com/export/json/nn', 'xtype' => 'textfield', 'namespace' => 'kitchenimport', 'area' => 'kitchenimport_feed'),
    array('key' => 'kitchenimport_feed_timeout', 'value' => 180, 'xtype' => 'numberfield', 'namespace' => 'kitchenimport', 'area' => 'kitchenimport_feed'),
    array('key' => 'kitchenimport_price_mode', 'value' => 'retail', 'xtype' => 'textfield', 'namespace' => 'kitchenimport', 'area' => 'kitchenimport_import'),
    array('key' => 'kitchenimport_product_template', 'value' => 0, 'xtype' => 'numberfield', 'namespace' => 'kitchenimport', 'area' => 'kitchenimport_import'),
    array('key' => 'kitchenimport_parent_resource', 'value' => 0, 'xtype' => 'numberfield', 'namespace' => 'kitchenimport', 'area' => 'kitchenimport_import'),
    array('key' => 'kitchenimport_batch_size', 'value' => 50, 'xtype' => 'numberfield', 'namespace' => 'kitchenimport', 'area' => 'kitchenimport_import'),
);
