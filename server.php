<?php

use Factory\ConfigFactory;
use Factory\EventRecordDriverFactory;

spl_autoload_register(function(string $class): void {
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $class) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

$config = new ConfigFactory()->create();
$eventRecordDriver = new EventRecordDriverFactory()->create($config);

$topic = $_GET['topic'] ?? 'default';

// POST: публикация события
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: text/plain; charset=utf-8');

    $publisher = new EventPublisher($eventRecordDriver);

    try {
        $publisher->publish($topic, file_get_contents('php://input'), $_GET['id'] ?? null, $_GET['type'] ?? null);
        echo 'Event published';
        exit(0);
    } catch (Throwable $exception) {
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
