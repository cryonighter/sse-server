<?php

use Factory\ConfigFactory;
use Factory\EventRecordDriverFactory;
use OutputAdapter\StandardOutputAdapter;

require 'autoload.php';

$config = new ConfigFactory()->create();
$eventRecordDriver = new EventRecordDriverFactory()->create($config);

$topic = $_GET['topic'] ?? 'default';

// POST: публикация события
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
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
        new StandardOutputAdapter(),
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
echo 'Only GET or POST methods are allowed.';
exit(1);
