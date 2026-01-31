<?php

namespace EventStorageAdapter\MemcachedAdapter;

use Memcached;
use RuntimeException;

class DefaultMemcachedAdapter implements MemcachedAdapterInterface
{
    private Memcached $memcached;

    public function __construct(string $host, int $port) {
        $this->memcached = new Memcached();
        $this->memcached->addServer($host, $port);

        if (!$this->memcached->getStats()) {
            throw new RuntimeException("Can't connect to Memcached at $host:$port");
        }
    }

    public function getStats(?string $type = null): array|false
    {
        return $this->memcached->getStats($type);
    }

    public function get(string $key, ?callable $cache_cb = null, int $flags = 0): mixed
    {
        return $this->memcached->get($key, $cache_cb, $flags);
    }

    public function set(string $key, mixed $value, int $expiration = 0, int $udf_flags = 0): bool
    {
        return $this->memcached->set($key, $value, $expiration);
    }
}
