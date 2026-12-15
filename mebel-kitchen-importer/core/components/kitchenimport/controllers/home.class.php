<?php
class KitchenImportHomeManagerController extends modExtraManagerController
{
    public $kitchenImport;

    public function initialize()
    {
        $this->kitchenImport=$this->modx->getService('kitchenimport','KitchenImport',MODX_CORE_PATH.'components/kitchenimport/model/');
        parent::initialize();
    }

    public function getLanguageTopics()
    {
        return array('kitchenimport:default');
    }

    public function checkPermissions()
    {
        return true;
    }

    public function getPageTitle()
    {
        return $this->modx->lexicon('kitchenimport');
    }

    public function loadCustomCssJs()
    {
        $this->addJavascript($this->kitchenImport->config['assetsUrl'].'js/mgr/kitchenimport.js');
        $config=array(
            'connectorUrl'=>$this->kitchenImport->config['connectorUrl'],
            'feedUrl'=>$this->modx->getOption('kitchenimport_feed_url',null,'https://mebel.com/export/json/nn')
        );
        $this->addHtml('<script type="text/javascript">window.KitchenImportConfig='.json_encode($config).';Ext.onReady(function(){KitchenImportManager.init();});</script>');
    }

    public function getTemplateFile()
    {
        $this->content.='<div id="kitchenimport-panel-home-div"></div>';
        return '';
    }
}
