<?php

namespace EventRecordDriver;

use Config;
use EventStorageAdapter\MemcachedAdapter\MemcachedAdapterInterface;

readonly class MemcachedEventRecordDriver implements EventRecordDriverInterface
{
    public function __construct(
        private MemcachedAdapterInterface $memcached,
        private Config $config,
    ) {
    }

    public function addEventRecord(string $topic, string $record): void
    {
        $key = $this->getTopicKey($topic);

        $records = $this->memcached->get($key) ?: [];

        $records[] = $record;

        if (count($records) > $this->config->size) {
            $records = array_slice($records, -$this->config->size);
        }

        $this->memcached->set($key, $records, $this->config->ttl);
    }

    public function getEventRecords(string $topic): array
    {
        return $this->memcached->get($this->getTopicKey($topic)) ?: [];
    }

    private function getTopicKey(string $topic): string
    {
        return 'sse:topic:' . sha1($topic);
    }
}
