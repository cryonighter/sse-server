<?php

namespace Factory;

use Config;
use Env;

class ConfigFactory
{
    public function create(): Config
    {
        return new Config(
            filter_var(getenv(Env::SIZE), FILTER_VALIDATE_INT) ?: 30,
            filter_var(getenv(Env::TTL), FILTER_VALIDATE_INT) ?: 3600,
            filter_var(getenv(Env::RETRY), FILTER_VALIDATE_INT) ?: 3,
            filter_var(getenv(Env::HEARTBEAT), FILTER_VALIDATE_INT) ?: 10,
        );
    }
}
