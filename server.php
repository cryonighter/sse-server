<?php

spl_autoload_register(function(string $class): void {
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $class) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

$topicsDir = __DIR__ . '/topics';
$topic = $_GET['topic'] ?? 'default';

// POST: публикация события
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $publisher = new EventPublisher($topicsDir);

    try {
        $publisher->publish($topic, file_get_contents('php://input'));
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
    $config = new Config(
        filter_var(getenv('SIZE'), FILTER_VALIDATE_INT) ?: 30,
        filter_var(getenv('TTL'), FILTER_VALIDATE_INT) ?: 3600,
        filter_var(getenv('RETRY'), FILTER_VALIDATE_INT) ?: 3,
        filter_var(getenv('HEARTBEAT'), FILTER_VALIDATE_INT) ?: 10,
    );

    $streamer = new EventStreamer($config, $topicsDir);

    try {
        $streamer->stream($topic, $_SERVER['HTTP_LAST_EVENT_ID'] ?? null);
        exit(0);
    } catch (Throwable $exception) {
        header('Content-Type: text/plain; charset=utf-8');
        http_response_code($exception->getCode());
        echo $exception->getMessage();
        exit(1);
    }
}

// Другие методы не поддерживаются
http_response_code(405);
header('Content-Type: text/plain; charset=utf-8');
echo 'Only GET or POST methods are allowed.';
exit(1);
