<?php

use Factory\ConfigFactory;
use Factory\EventRecordDriverFactory;
use OutputAdapter\DefaultOutputAdapter;

require 'autoload.php';

$config = new ConfigFactory()->create();
$eventRecordDriver = new EventRecordDriverFactory()->create($config);

$corsOrigin = getenv(Env::CORS_ORIGIN) ?: null;
$requestMethod = $_SERVER['REQUEST_METHOD'];

// CORS заголовки
if ($corsOrigin) {
    header('Access-Control-Allow-Origin: ' . $corsOrigin);
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Last-Event-ID');
    header('Access-Control-Expose-Headers: Content-Type');

    // Обработка preflight запроса
    if ($requestMethod === 'OPTIONS') {
        http_response_code(204);
        exit(0);
    }
}

$topic = $_GET['topic'] ?? 'default';

// POST: публикация события
if ($requestMethod === 'POST') {
    header('Content-Type: text/plain; charset=utf-8');

    $publisher = new EventPublisher($eventRecordDriver);

    try {
        $publisher->publish(
            $topic,
            file_get_contents('php://input'),
            $_GET['id'] ?? null,
            $_GET['type'] ?? null,
        );
        echo 'Event published';
        exit(0);
    } catch (Throwable $exception) {
        http_response_code($exception->getCode());
        echo $exception->getMessage();
        exit(1);
    }
}

// GET: стриминг событий
if ($requestMethod=== 'GET') {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');

    if (function_exists('apache_setenv')) {
        apache_setenv('no-gzip', '1');
    }

    ini_set('output_buffering', 'off');
    ini_set('zlib.output_compression', false);

    while (ob_get_level() > 0) {
        ob_end_flush();
    }

    set_time_limit(0);

    $streamer = new EventStreamer(
        new DefaultOutputAdapter(),
        new EventHistory($eventRecordDriver, $config),
        $config,
    );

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
echo 'Only GET or POST methods are allowed';
exit(1);
