<?php

namespace EventRecordDriver;

use Config;
use Redis;
use RuntimeException;

class RedisEventRecordDriver implements EventRecordDriverInterface
{
    private Redis $redis;

    public function __construct(
        string $host,
        int $port,
        private readonly Config $config,
    ) {
        $this->redis = new Redis();

        if (!$this->redis->connect($host, $port)) {
            throw new RuntimeException("Can't connect to Redis at $host:$port");
        }
    }

    public function addEventRecord(string $topic, string $record): void
    {
        $key = $this->getTopicKey($topic);

        // Добавляем запись в конец списка
        $this->redis->rPush($key, $record);

        // Обрезаем список до максимального размера
        $this->redis->lTrim($key, -$this->config->size, -1);

        // Устанавливаем TTL на весь список
        $this->redis->expire($key, $this->config->ttl);
    }

    public function getEventRecords(string $topic): array
    {
        return $this->redis->lRange($this->getTopicKey($topic), 0, -1) ?: [];
    }

    private function getTopicKey(string $topic): string
    {
        return 'sse:topic:' . sha1($topic);
    }
}
