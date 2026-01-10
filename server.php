<?php

use EventRecordDriver\ApcuEventRecordDriver;
use EventRecordDriver\FileEventRecordDriver;
use EventRecordDriver\MemcachedEventRecordDriver;
use EventRecordDriver\RedisEventRecordDriver;
use EventRecordDriver\SqliteEventRecordDriver;

spl_autoload_register(function(string $class): void {
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $class) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

$config = new Config(
    filter_var(getenv('SIZE'), FILTER_VALIDATE_INT) ?: 30,
    filter_var(getenv('TTL'), FILTER_VALIDATE_INT) ?: 3600,
    filter_var(getenv('RETRY'), FILTER_VALIDATE_INT) ?: 3,
    filter_var(getenv('HEARTBEAT'), FILTER_VALIDATE_INT) ?: 10,
);

$driverType = getenv('DRIVER') ?: 'files';

$eventRecordDriver = match ($driverType) {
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
        dbPath: getenv('SQLITE_PATH') ?: __DIR__ . '/storage/events.db',
        config: $config,
    ),
    'files' => new FileEventRecordDriver(
        topicsDir: getenv('FILE_DIR') ?: __DIR__ . '/storage/topics',
        config: $config,
    ),
    default => throw new RuntimeException("Unknown driver: $driverType")
};

$topic = $_GET['topic'] ?? 'default';

// POST: публикация события
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $publisher = new EventPublisher($eventRecordDriver);

    try {
        $publisher->publish($topic, file_get_contents('php://input'), $_GET['id'] ?? null, $_GET['type'] ?? null);
        exit(0);
    } catch (Throwable $exception) {
        header('Content-Type: text/plain; charset=utf-8');
        http_response_code($exception->getCode());
        echo $exception->getMessage();
        exit(1);
    }
}

// GET: стриминг событий
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $streamer = new EventStreamer($eventRecordDriver, $config);

    try {
        $streamer->stream($topic, $_SERVER['HTTP_LAST_EVENT_ID'] ?? null);
        exit(0);
    } catch (Throwable) {
        // Здесь уже отправлены SSE заголовки и какие-то данные, поэтому просто закрываем соединение
        exit(1);
    }
}

// Другие методы не поддерживаются
http_response_code(405);
header('Content-Type: text/plain; charset=utf-8');
echo 'Only GET or POST methods are allowed.';
exit(1);
