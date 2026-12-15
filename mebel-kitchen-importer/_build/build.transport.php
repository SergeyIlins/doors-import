<?php
/**
 * Build Mebel Kitchen Importer transport package for MODX Revolution 2.
 * Run: /usr/bin/php7.4 _build/build.transport.php
 */
set_time_limit(0);
error_reporting(E_ALL);
ini_set('display_errors', '1');

$projectRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR;
$configFile = __DIR__ . DIRECTORY_SEPARATOR . 'build.config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing _build/build.config.php. Copy build.config.sample.php and set MODX_CORE_PATH.\n");
    exit(1);
}
require_once $configFile;
if (!defined('MODX_CORE_PATH') || !is_file(MODX_CORE_PATH . 'model/modx/modx.class.php')) {
    fwrite(STDERR, "MODX_CORE_PATH is invalid.\n");
    exit(1);
}
if (!defined('MODX_CONFIG_KEY')) {
    define('MODX_CONFIG_KEY', 'config');
}

require_once MODX_CORE_PATH . 'model/modx/modx.class.php';
$modx = new modX();
$modx->initialize('mgr');
$modx->setLogLevel(modX::LOG_LEVEL_INFO);
$modx->setLogTarget('ECHO');
$modx->loadClass('transport.modPackageBuilder', '', false, true);

$builder = new modPackageBuilder($modx);
$builder->createPackage('kitchenimport', '0.1.0', 'alpha1');
$builder->registerNamespace('kitchenimport', false, true, '{core_path}components/kitchenimport/');

$coreSource = rtrim($projectRoot . 'core/components/kitchenimport', DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
$assetsSource = rtrim($projectRoot . 'assets/components/kitchenimport', DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
$resolverSource = $projectRoot . '_build/resolvers/tables.resolver.php';
foreach (array($coreSource, $assetsSource, $resolverSource) as $path) {
    if (!file_exists($path)) {
        fwrite(STDERR, "Missing package source: {$path}\n");
        exit(1);
    }
}

/* Namespace vehicle */
$namespace = $modx->newObject('modNamespace');
$namespace->fromArray(array(
    'name' => 'kitchenimport',
    'path' => '{core_path}components/kitchenimport/',
    'assets_path' => '',
), '', true, true);
$vehicle = $builder->createVehicle($namespace, array(
    xPDOTransport::PRESERVE_KEYS => true,
    xPDOTransport::UPDATE_OBJECT => true,
    xPDOTransport::UNIQUE_KEY => 'name',
));
$builder->putVehicle($vehicle);

/* Manager menu vehicle */
$menu = $modx->newObject('modMenu');
$menu->fromArray(array(
    'text' => 'kitchenimport',
    'parent' => 'components',
    'action' => 'home',
    'description' => 'kitchenimport_menu_desc',
    'icon' => '',
    'menuindex' => 0,
    'params' => '',
    'handler' => '',
    'permissions' => '',
    'namespace' => 'kitchenimport',
), '', true, true);
$vehicle = $builder->createVehicle($menu, array(
    xPDOTransport::PRESERVE_KEYS => true,
    xPDOTransport::UPDATE_OBJECT => true,
    xPDOTransport::UNIQUE_KEY => 'text',
));
$builder->putVehicle($vehicle);

/* Default settings: do not overwrite existing user values during upgrades. */
foreach (include __DIR__ . '/data/settings.php' as $settingData) {
    $setting = $modx->newObject('modSystemSetting');
    $setting->fromArray($settingData, '', true, true);
    $vehicle = $builder->createVehicle($setting, array(
        xPDOTransport::PRESERVE_KEYS => true,
        xPDOTransport::UPDATE_OBJECT => false,
        xPDOTransport::UNIQUE_KEY => 'key',
    ));
    $builder->putVehicle($vehicle);
}

/* Component files and additive schema resolver */
$category = $modx->newObject('modCategory');
$category->set('category', 'KitchenImport');
$vehicle = $builder->createVehicle($category, array(
    xPDOTransport::UNIQUE_KEY => 'category',
    xPDOTransport::UPDATE_OBJECT => true,
));
$vehicle->resolve('file', array(
    'source' => $coreSource,
    'target' => "return MODX_CORE_PATH . 'components/';",
));
$vehicle->resolve('file', array(
    'source' => $assetsSource,
    'target' => "return MODX_ASSETS_PATH . 'components/';",
));
$vehicle->resolve('php', array('source' => $resolverSource));
$builder->putVehicle($vehicle);

$builder->setPackageAttributes(array(
    'readme' => file_get_contents($projectRoot . 'README.md'),
    'changelog' => file_get_contents($projectRoot . 'CHANGELOG.md'),
));
$builder->pack();

$modx->log(modX::LOG_LEVEL_INFO, 'Built kitchenimport-0.1.0-alpha1.transport.zip in ' . MODX_CORE_PATH . 'packages/');
session_write_close();
