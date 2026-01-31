<?php

namespace EventStorageAdapter\RedisAdapter;

use Redis;
use RuntimeException;

class DefaultRedisAdapter implements RedisAdapterInterface
{
    private Redis $redis;

    public function __construct(string $host, int $port) {
        $this->redis = new Redis();

        if (!$this->redis->connect($host, $port)) {
            throw new RuntimeException("Can't connect to Redis at $host:$port");
        }
    }

    public function rPush(string $key, mixed $value): Redis|int|false
    {
        return $this->redis->rPush($key, $value);
    }

    public function lRange(string $key, int $start, int $stop): array|false
    {
        return $this->redis->lRange($key, $start, $stop);
    }

    public function lTrim(string $key, int $start, int $stop): Redis|int|false
    {
        return $this->redis->lTrim($key, $start, $stop);
    }

    public function expire(string $key, int $seconds): Redis|int|false
    {
        return $this->redis->expire($key, $seconds);
    }
}
