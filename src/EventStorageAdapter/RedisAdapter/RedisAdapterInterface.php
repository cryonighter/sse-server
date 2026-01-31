<?php

namespace EventStorageAdapter\RedisAdapter;

interface RedisAdapterInterface
{
    public function rPush(string $key, mixed $value): mixed;

    public function lRange(string $key, int $start, int $stop): mixed;

    public function lTrim(string $key, int $start, int $stop): mixed;

    public function expire(string $key, int $seconds): mixed;
}
