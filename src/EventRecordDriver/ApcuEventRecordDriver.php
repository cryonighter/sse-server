<?php

namespace EventRecordDriver;

use Config;
use RuntimeException;

readonly class ApcuEventRecordDriver implements EventRecordDriverInterface
{
    public function __construct(
        private Config $config,
    ) {
        if (!extension_loaded('apcu')) {
            throw new RuntimeException('APCu extension is not loaded');
        }

        if (!apcu_enabled()) {
            throw new RuntimeException('APCu is not enabled');
        }
    }

    public function addEventRecord(string $topic, string $record): void
    {
        $key = $this->getTopicKey($topic);

        $records = apcu_fetch($key) ?: [];

        $records[] = $record;

        if (count($records) > $this->config->size) {
            $records = array_slice($records, -$this->config->size);
        }

        apcu_store($key, $records, $this->config->ttl);
    }

    public function getEventRecords(string $topic): array
    {
        return apcu_fetch($this->getTopicKey($topic)) ?: [];
    }

    private function getTopicKey(string $topic): string
    {
        return 'sse:topic:' . sha1($topic);
    }
}
