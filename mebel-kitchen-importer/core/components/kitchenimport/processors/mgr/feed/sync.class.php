<?php
class KitchenImportFeedSyncProcessor extends modProcessor
{
    public function process()
    {
        if (!$this->modx->user || !$this->modx->user->isAuthenticated('mgr')) {
            return $this->failure('Manager authentication is required.');
        }
        try {
            $service = $this->modx->getService('kitchenimport','KitchenImport',MODX_CORE_PATH.'components/kitchenimport/model/');
            if (!$service) { return $this->failure('Kitchen Importer service could not be loaded.'); }
            $result = $service->syncFeed();
            return $this->success($result['message'],$result);
        } catch (Exception $e) {
            $this->modx->log(modX::LOG_LEVEL_ERROR,'[kitchenimport] '.$e->getMessage());
            return $this->failure($e->getMessage());
        }
    }
}
return 'KitchenImportFeedSyncProcessor';
