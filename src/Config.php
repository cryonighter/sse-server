<?php

readonly class Config
{
    public function __construct(
        public int $size,
        public int $ttl,
        public int $retry,
        public int $heartbeat,
    ) {
    }
}
