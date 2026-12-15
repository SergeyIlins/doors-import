<?php

/**
 * The home manager controller for doImport.
 *
 */
class doImportHomeManagerController extends modExtraManagerController
{
    /** @var doImport $doImport */
    public $doImport;


    /**
     *
     */
    public function initialize()
    {
        $this->doImport = $this->modx->getService('doImport', 'doImport', MODX_CORE_PATH . 'components/doimport/model/');
        parent::initialize();
    }


    /**
     * @return array
     */
    public function getLanguageTopics()
    {
        return ['doimport:default'];
    }


    /**
     * @return bool
     */
    public function checkPermissions()
    {
        return true;
    }


    /**
     * @return null|string
     */
    public function getPageTitle()
    {
        return $this->modx->lexicon('doimport');
    }


    /**
     * @return void
     */
    public function loadCustomCssJs()
    {
        $this->addCss($this->doImport->config['cssUrl'] . 'mgr/main.css');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/doimport.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/misc/utils.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/misc/combo.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/widgets/items.grid.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/widgets/cats.grid.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/widgets/items.windows.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/widgets/cats.windows.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/widgets/home.panel.js');
        $this->addJavascript($this->doImport->config['jsUrl'] . 'mgr/sections/home.js');

        $this->addHtml('<script type="text/javascript">
        doImport.config = ' . json_encode($this->doImport->config) . ';
        doImport.config.connector_url = "' . $this->doImport->config['connectorUrl'] . '";
        Ext.onReady(function() {MODx.load({ xtype: "doimport-page-home"});});
        </script>');
    }


    /**
     * @return string
     */
    public function getTemplateFile()
    {
        $this->content .= '<div id="doimport-panel-home-div"></div>';

        return '';
    }
}