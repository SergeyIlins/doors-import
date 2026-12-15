<?php
/**
 * Main Kitchen Importer service.
 */
class KitchenImport
{
    public $modx;
    public $config = array();

    public function __construct(modX $modx, array $config = array())
    {
        $this->modx = $modx;
        $corePath = $modx->getOption('kitchenimport.core_path', null, $modx->getOption('core_path') . 'components/kitchenimport/');
        $assetsUrl = $modx->getOption('kitchenimport.assets_url', null, $modx->getOption('assets_url') . 'components/kitchenimport/');
        $this->config = array_merge(array(
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'processorPath' => $corePath . 'processors/',
            'assetsUrl' => $assetsUrl,
            'connectorUrl' => $assetsUrl . 'connector.php',
            'feedUrl' => $modx->getOption('kitchenimport_feed_url', null, 'https://mebel.com/export/json/nn'),
        ), $config);

        require_once $corePath . 'model/kitchenimport/feed/client.class.php';
        require_once $corePath . 'model/kitchenimport/feed/validator.class.php';
        require_once $corePath . 'model/kitchenimport/feed/repository.class.php';
        require_once $corePath . 'model/kitchenimport/feed/synchronizer.class.php';
    }

    public function syncFeed()
    {
        return (new KitchenImportFeedSynchronizer($this->modx, $this->config))->sync();
    }

    public function getStatus()
    {
        return (new KitchenImportRepository($this->modx))->getStatus();
    }
}
