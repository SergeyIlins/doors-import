<?php
/**
 * Fetch -> decode -> validate -> atomic staging snapshot.
 */
class KitchenImportFeedSynchronizer
{
    private $modx;
    private $client;
    private $validator;
    private $repository;

    public function __construct(modX $modx, array $config = array())
    {
        $this->modx = $modx;
        $this->client = new KitchenImportFeedClient();
        $this->validator = new KitchenImportFeedValidator();
        $this->repository = new KitchenImportRepository($modx);
    }

    public function sync()
    {
        $url = $this->modx->getOption('kitchenimport_feed_url', null, 'https://mebel.com/export/json/nn');
        $timeout = (int)$this->modx->getOption('kitchenimport_feed_timeout', null, 180);
        $body = $this->client->fetch($url, $timeout);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Feed JSON decode failed: ' . json_last_error_msg());
        }
        $validated = $this->validator->validate($data);
        $runId = $this->repository->createRun($url, hash('sha256', $body), $validated['stats']);

        try {
            $stored = $this->repository->storeSnapshot($validated['data'], $runId);
            $stats = array_merge($validated['stats'], $stored);
            $message = 'Feed validated and staged successfully.';
            $this->repository->finishRun($runId, 'success', $message, $stats);
            return array('success' => true, 'message' => $message, 'stats' => $stats, 'warnings' => $validated['warnings']);
        } catch (Throwable $e) {
            $this->repository->finishRun($runId, 'failed', $e->getMessage(), $validated['stats']);
            throw $e;
        }
    }
}
