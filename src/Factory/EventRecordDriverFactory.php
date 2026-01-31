<?php

namespace Factory;

use Config;
use Env;
use EventRecordDriver\EventRecordDriverInterface;
use EventRecordDriver\ApcuEventRecordDriver;
use EventRecordDriver\FileEventRecordDriver;
use EventRecordDriver\MemcachedEventRecordDriver;
use EventRecordDriver\RedisEventRecordDriver;
use EventRecordDriver\SqliteEventRecordDriver;
use EventStorageAdapter\MemcachedAdapter\DefaultMemcachedAdapter;
use EventStorageAdapter\RedisAdapter\DefaultRedisAdapter;
use RuntimeException;

readonly class EventRecordDriverFactory
{
    public function create(Config $config): EventRecordDriverInterface
    {
        $driverType = getenv(Env::DRIVER) ?: 'files';

        return match ($driverType) {
            'redis' => new RedisEventRecordDriver(
                new DefaultRedisAdapter(
                    getenv(Env::REDIS_HOST) ?: 'redis',
                    getenv(Env::REDIS_PORT) ?: 6379,
                ),
                $config,
            ),
            'memcached' => new MemcachedEventRecordDriver(
                new DefaultMemcachedAdapter(
                    getenv(Env::MEMCACHED_HOST) ?: 'memcached',
                    getenv(Env::MEMCACHED_PORT) ?: 11211,
                ),
                $config,
            ),
            'apcu' => new ApcuEventRecordDriver(
                config: $config,
            ),
            'sqlite' => new SqliteEventRecordDriver(
                dbPath: getenv(Env::SQLITE_PATH) ?: $this->defaultSQLiteStorage(),
                config: $config,
            ),
            'files' => new FileEventRecordDriver(
                topicsDir: getenv(Env::FILE_DIR) ?: $this->defaultFileStorage(),
                config: $config,
            ),
            default => throw new RuntimeException("Unknown driver: $driverType")
        };
    }

    protected function defaultSQLiteStorage(): string
    {
        return $this->defaultFileStorageDir() . '/events.db';
    }

    protected function defaultFileStorage(): string
    {
        return $this->defaultFileStorageDir() . '/topics';
    }

    private function defaultFileStorageDir(): string
    {
        return __DIR__ . '/../../storage';
    }
}
