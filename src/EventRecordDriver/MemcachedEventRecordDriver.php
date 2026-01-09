<?php

namespace EventRecordDriver;

use Config;
use Memcached;
use RuntimeException;

class MemcachedEventRecordDriver implements EventRecordDriverInterface
{
    private Memcached $memcached;

    public function __construct(
        string $host,
        int $port,
        private readonly Config $config,
    ) {
        $this->memcached = new Memcached();
        $this->memcached->addServer($host, $port);

        if (!$this->memcached->getStats()) {
            throw new RuntimeException("Can't connect to Memcached at $host:$port");
        }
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
