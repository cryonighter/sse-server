<?php

use Factory\ConfigFactory;
use Factory\EventRecordDriverFactory;
use Swoole\Coroutine;
use Swoole\Http\Server;
use Swoole\Http\Request;
use Swoole\Http\Response;

require 'autoload.php';

$config = new ConfigFactory()->create();
$eventRecordDriver = new EventRecordDriverFactory()->create($config);
$publisher = new EventPublisher($eventRecordDriver);
$eventStorage = new EventHistory($eventRecordDriver, $config);

$server = new Server('0.0.0.0', 9502);

$server->set(
    [
        'worker_num' => 4,
        'enable_coroutine' => true,
        'max_coroutine' => 100000,
        'output_buffer_size' => 128 * 1024, // 128KB
    ],
);

$server->on('request', function (Request $request, Response $response) use ($publisher, $eventStorage, $config) {
    $topic = $request->get['topic'] ?? 'default';

    if ($request->server['request_method'] === 'POST') {
        try {
            // POST запросы тоже могут быть в корутине, если драйвер поддерживает async
            $publisher->publish(
                $topic,
                $request->rawContent(),
                $request->get['id'] ?? null,
                $request->get['type'] ?? null,
            );
            $response->end('Event published');
        } catch (Throwable $exception) {
            $response->status($exception->getCode() ?: 500);
            $response->end($exception->getMessage());
        }
        return;
    }

    if ($request->server['request_method'] === 'GET') {
        $response->header('Content-Type', 'text/event-stream');
        $response->header('Cache-Control', 'no-cache');
        $response->header('Connection', 'keep-alive');
        $response->header('X-Accel-Buffering', 'no');

        $lastEventId = $request->header['last-event-id'] ?? null;

        $response->write('retry: ' . ($config->retry * 1000) . "\n\n");

        go(function () use ($eventStorage, $response, $topic, $lastEventId, $config) {
            $lastMessageTime = time();

            try {
                while (true) {
                    if ($response->isWritable() === false) {
                        break;
                    }

                    // Heartbeat
                    if (time() - $lastMessageTime > $config->heartbeat) {
                        if (!$response->write(":\n\n")) {
                            // Буфер переполнен - отдаём управление планировщику и даем время клиенту прочитать
                            Coroutine::sleep(0.1);
                            continue;
                        }
                        $lastMessageTime = time();
                    }

                    foreach ($eventStorage->getEvents($topic, $lastEventId) as $event) {
                        $message = '';
                        if ($event->type) {
                            $message .= "event: $event->type\n";
                        }
                        $message .= "id: $event->id\n";
                        $message .= "data: $event->data\n\n";

                        if (!$response->write($message)) {
                            break;
                        }

                        $lastEventId = $event->id;
                        $lastMessageTime = time();
                    }

                    Coroutine::sleep(0.5);
                }
            } catch (Throwable $exception) {
                error_log('SSE connection error: ' . $exception->getMessage());
            } finally {
                if ($response->isWritable()) {
                    $response->end();
                }
            }
        });

        return;
    }

    $response->status(405);
    $response->end('Only GET or POST methods are allowed.');
});

echo "Server started at http://127.0.0.1:9502\n";
$server->start();
