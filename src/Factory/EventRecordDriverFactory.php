<?php

namespace Factory;

use Config;
use EventRecordDriver\EventRecordDriverInterface;
use EventRecordDriver\ApcuEventRecordDriver;
use EventRecordDriver\FileEventRecordDriver;
use EventRecordDriver\MemcachedEventRecordDriver;
use EventRecordDriver\RedisEventRecordDriver;
use EventRecordDriver\SqliteEventRecordDriver;
use RuntimeException;

readonly class EventRecordDriverFactory
{
    public function create(Config $config): EventRecordDriverInterface
    {
        $driverType = getenv('DRIVER') ?: 'files';

        return match ($driverType) {
            'redis' => new RedisEventRecordDriver(
                host: getenv('REDIS_HOST') ?: 'redis',
                port: (int)(getenv('REDIS_PORT') ?: 6379),
                config: $config,
            ),
            'memcached' => new MemcachedEventRecordDriver(
                host: getenv('MEMCACHED_HOST') ?: 'memcached',
                port: (int)(getenv('MEMCACHED_PORT') ?: 11211),
                config: $config,
            ),
            'apcu' => new ApcuEventRecordDriver(
                config: $config,
            ),
            'sqlite' => new SqliteEventRecordDriver(
                dbPath: getenv('SQLITE_PATH') ?: $this->defaultFileStorageDir() . '/events.db',
                config: $config,
            ),
            'files' => new FileEventRecordDriver(
                topicsDir: getenv('FILE_DIR') ?: $this->defaultFileStorageDir() . '/topics',
                config: $config,
            ),
            default => throw new RuntimeException("Unknown driver: $driverType")
        };
    }

    private function defaultFileStorageDir(): string
    {
        return __DIR__ . '/../../storage';
    }
}
