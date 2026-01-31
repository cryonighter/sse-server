<?php

namespace EventStorageAdapter\RedisAdapter;

use RuntimeException;
use Swoole\Coroutine\Redis;

class SwooleRedisAdapter implements RedisAdapterInterface
{
    private Redis $redis;

    public function __construct(string $host, int $port) {
        $this->redis = new Redis();

        if (!$this->redis->connect($host, $port)) {
            throw new RuntimeException("Can't connect to Redis at $host:$port");
        }
    }

    public function rPush(string $key, mixed $value): mixed
    {
        return $this->redis->rPush($key, $value);
    }

    public function lRange(string $key, int $start, int $stop): mixed
    {
        return $this->redis->lRange($key, $start, $stop);
    }

    public function lTrim(string $key, int $start, int $stop): mixed
    {
        return $this->redis->lTrim($key, $start, $stop);
    }

    public function expire(string $key, int $seconds): mixed
    {
        return $this->redis->expire($key, $seconds);
    }
}
