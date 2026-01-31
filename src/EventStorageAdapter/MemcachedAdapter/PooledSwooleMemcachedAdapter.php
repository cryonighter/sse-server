<?php

namespace EventStorageAdapter\MemcachedAdapter;

use RuntimeException;
use Swoole\Coroutine\Channel;

class PooledSwooleMemcachedAdapter implements MemcachedAdapterInterface
{
    private Channel $pool;
    private Channel $mutex;
    private int $currentSize = 0;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly float $timeout = 1.0,
        int $startSize = 5,
        int $maxSize = 25,
    ) {
        $this->pool = new Channel($maxSize);

        $this->mutex = new Channel(1);
        $this->mutex->push(true);

        for ($i = 0; $i < $startSize; $i++) {
            $this->pool->push($this->createConnection());
        }
    }

    public function get(string $key, ?callable $cache_cb = null, int $flags = 0): mixed
    {
        return $this->executeWithRetry(
            fn(SwooleMemcachedAdapter $client): mixed => $client->get($key, $cache_cb, $flags),
        );
    }

    public function set(string $key, mixed $value, int $expiration = 0, int $udf_flags = 0): bool
    {
        return $this->executeWithRetry(
            fn(SwooleMemcachedAdapter $client): bool => $client->set($key, $value, $expiration, $udf_flags),
        );
    }

    public function getStats(?string $type = null): array|false
    {
        return $this->executeWithRetry(
            fn(SwooleMemcachedAdapter $client): array|false => $client->getStats($type),
        );
    }

    private function executeWithRetry(callable $operation, int $tries = 2): mixed
    {
        $client = $this->getConnection();

        try {
            $result = $operation($client);

            $this->pool->push($client);

            return $result;
        } catch (RuntimeException $e) {
            $this->currentSize--;
            $tries--;

            if ($tries <= 0) {
                throw $e;
            }

            return $this->executeWithRetry($operation, $tries);
        }
    }

    private function getConnection(): SwooleMemcachedAdapter
    {
        $client = $this->pool->pop(0.001);

        if ($client === false) {
            $this->mutex->pop();

            try {
                if ($this->currentSize < $this->pool->capacity) {
                    $client = $this->createConnection();
                } else {
                    $client = $this->pool->pop(-1);
                }
            } finally {
                $this->mutex->push(true);
            }
        }

        return $client;
    }

    private function createConnection(): SwooleMemcachedAdapter
    {
        $client = new SwooleMemcachedAdapter($this->host, $this->port, $this->timeout);

        $this->currentSize++;

        return $client;
    }

    public function __destruct()
    {
        while (!$this->pool->isEmpty()) {
            $this->pool->pop();
        }
        $this->pool->close();
    }
}
