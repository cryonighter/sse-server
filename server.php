<?php

$topic = $_GET['topic'] ?? 'default';
$topicFile = __DIR__ . '/topics/' . sha1($topic) . '.txt';

// Создаём директорию для топиков, если её нет
if (!is_dir(__DIR__ . '/topics')) {
    mkdir(__DIR__ . '/topics', 0755, true);
}

// Обработка POST-запроса (запись события)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');

    if (empty($input)) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Empty request body';
        exit(1);
    }

    // Записываем событие в файл (добавляем к существующим)
    $event = [
        'id' => time() . mt_rand(1000, 9999),
        'timestamp' => date('Y-m-d H:i:s'),
        'data' => $input,
    ];

    file_put_contents($topicFile, json_encode($event) . "\n", FILE_APPEND | LOCK_EX);

    header('Content-Type: text/plain; charset=utf-8');
    echo 'Event published';
    exit(0);
}

// Проверка метода
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Only GET or POST methods are allowed.';
    exit(1);
}

// Устанавливаем заголовки для SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Для nginx

// Отключаем буферизацию PHP
if (function_exists('apache_setenv')) {
    apache_setenv('no-gzip', '1');
}
ini_set('output_buffering', 'off');
ini_set('zlib.output_compression', false);

// Закрываем существующие буферы (на всякий случай)
while (ob_get_level() > 0) {
    ob_end_flush();
}

// Отключаем ограничение времени выполнения скрипта
set_time_limit(0);

$lastEventId = $_SERVER['HTTP_LAST_EVENT_ID'] ?? 0;

// Устанавливаем retry интервал
echo "retry: 3000\n\n";
flush();

$lastModified = 0;

while (true) {
    // Проверяем, не отключился ли клиент
    if (connection_aborted()) {
        break;
    }

    // Heartbeat
    echo ":\n\n";
    flush();

    // Проверяем, изменился ли файл
    if (file_exists($topicFile)) {
        clearstatcache(true, $topicFile);
        $currentModified = filemtime($topicFile);

        if ($currentModified > $lastModified) {
            // Читаем новые события
            $content = file_get_contents($topicFile);
            $lines = explode("\n", trim($content));

            foreach ($lines as $line) {
                if (empty($line)) {
                    continue;
                }

                $event = json_decode($line, true);

                if ($event && $event['id'] > $lastEventId) {
                    echo "id: {$event['id']}\n";
                    echo "data: {$event['data']}\n\n";
                    flush();

                    $lastEventId = $event['id'];
                }
            }

            $lastModified = $currentModified;
        }
    }

    sleep(1);
}
