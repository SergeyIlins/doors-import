<?php
class KitchenImportFeedStatusProcessor extends modProcessor
{
    public function process()
    {
        if (!$this->modx->user || !$this->modx->user->isAuthenticated('mgr')) {
            return $this->failure('Manager authentication is required.');
        }
        try {
            $service = $this->modx->getService('kitchenimport','KitchenImport',MODX_CORE_PATH.'components/kitchenimport/model/');
            return $this->success('Kitchen staging status.',$service->getStatus());
        } catch (Exception $e) {
            $this->modx->log(modX::LOG_LEVEL_ERROR,'[kitchenimport] '.$e->getMessage());
            return $this->failure($e->getMessage());
        }
    }
}
return 'KitchenImportFeedStatusProcessor';
