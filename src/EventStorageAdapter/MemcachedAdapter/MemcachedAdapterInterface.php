<?php

namespace EventStorageAdapter\MemcachedAdapter;

interface MemcachedAdapterInterface
{
    public function getStats(?string $type = null): array|false;

    public function get(string $key, ?callable $cache_cb = null, int $flags = 0): mixed;

    public function set(string $key, mixed $value, int $expiration = 0, int $udf_flags = 0): bool;
}
