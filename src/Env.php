<?php

interface Env
{
    // SSE Settings
    public const string SIZE = 'SIZE';
    public const string TTL = 'TTL';
    public const string RETRY = 'RETRY';
    public const string HEARTBEAT = 'HEARTBEAT';

    // Driver Settings
    public const string DRIVER = 'DRIVER';
    public const string REDIS_HOST = 'REDIS_HOST';
    public const string REDIS_PORT = 'REDIS_PORT';
    public const string MEMCACHED_HOST = 'MEMCACHED_HOST';
    public const string MEMCACHED_PORT = 'MEMCACHED_PORT';
    public const string SQLITE_PATH = 'SQLITE_PATH';
    public const string FILE_DIR = 'FILE_DIR';

    // CORS Settings
    public const string CORS_ORIGIN = 'CORS_ORIGIN';
}