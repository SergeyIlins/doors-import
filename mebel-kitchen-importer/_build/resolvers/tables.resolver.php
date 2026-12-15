<?php
/**
 * Additive table installer; no existing tables or columns are removed or altered.
 * @var xPDOTransport $transport
 * @var array $options
 * @var modX $modx
 */
if (!$transport->xpdo) {
    return true;
}
$modx = $transport->xpdo;
$action = isset($options[xPDOTransport::PACKAGE_ACTION]) ? $options[xPDOTransport::PACKAGE_ACTION] : null;

if ($action === xPDOTransport::ACTION_INSTALL || $action === xPDOTransport::ACTION_UPGRADE) {
    $repositoryFile = MODX_CORE_PATH . 'components/kitchenimport/model/kitchenimport/feed/repository.class.php';
    if (!is_file($repositoryFile)) {
        $modx->log(modX::LOG_LEVEL_ERROR, '[kitchenimport] Repository file not found: ' . $repositoryFile);
        return false;
    }
    require_once $repositoryFile;
    $repository = new KitchenImportRepository($modx);
    if (!$repository->installSchema()) {
        $modx->log(modX::LOG_LEVEL_ERROR, '[kitchenimport] Could not create staging tables.');
        return false;
    }
    $modx->log(modX::LOG_LEVEL_INFO, '[kitchenimport] Staging tables are ready.');
}
return true;
