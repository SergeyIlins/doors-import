<?php
$root=dirname(dirname(dirname(dirname(__FILE__))));
$configFile=$root.'/config.core.php';
if (!is_file($configFile)) { die('MODX config.core.php not found.'); }
require_once $configFile;
require_once MODX_CORE_PATH.'config/'.MODX_CONFIG_KEY.'.inc.php';
require_once MODX_CONNECTORS_PATH.'index.php';

$modx->getService('kitchenimport','KitchenImport',MODX_CORE_PATH.'components/kitchenimport/model/');
$modx->lexicon->load('kitchenimport:default');
$corePath=$modx->getOption('kitchenimport_core_path',null,$modx->getOption('core_path').'components/kitchenimport/');
$modx->getRequest();
$modx->request->handleRequest(array('processors_path'=>$corePath.'processors/','location'=>''));
