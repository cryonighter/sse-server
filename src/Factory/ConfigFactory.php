<?php

namespace Factory;

use Config;

class ConfigFactory
{
    public function create(): Config
    {
        return new Config(
            filter_var(getenv('SIZE'), FILTER_VALIDATE_INT) ?: 30,
            filter_var(getenv('TTL'), FILTER_VALIDATE_INT) ?: 3600,
            filter_var(getenv('RETRY'), FILTER_VALIDATE_INT) ?: 3,
            filter_var(getenv('HEARTBEAT'), FILTER_VALIDATE_INT) ?: 10,
        );
    }
}
