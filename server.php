<?php

// Устанавливаем заголовки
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

// Получаем Last-Event-ID если клиент переподключился
$eventId = $_SERVER['HTTP_LAST_EVENT_ID'] ?? 0;

// Устанавливаем retry интервал
echo "retry: 3000\n\n";
flush();

$counter = 0;

while (true) {
    // Проверяем, не отключился ли клиент
    if (connection_aborted()) {
        break;
    }

    $eventId++;

    // Heartbeat (каждую итерацию)
    echo ":\n\n";

    if ($counter % 5 == 0) {
        $data = json_encode(
            [
                'time' => date('H:i:s'),
                'counter' => $counter,
            ],
        );

        echo "id: $eventId\n";
        echo "data: $data\n\n";
    }

    flush();

    sleep(1);

    $counter++;
}
