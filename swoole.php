<?php

use ChannelManager\SwooleChannelManager;
use Factory\ConfigFactory;
use Factory\EventRecordDriverFactory;
use OutputAdapter\SwooleOutputAdapter;
use Swoole\Http\Server;
use Swoole\Http\Request;
use Swoole\Http\Response;

require 'autoload.php';

$config = new ConfigFactory()->create();
$eventRecordDriver = new EventRecordDriverFactory()->create($config);
$publisher = new EventPublisher($eventRecordDriver);
$eventHistory = new EventHistory($eventRecordDriver, $config);

$topicChannelManager = new SwooleChannelManager();

$corsOrigin = getenv('CORS_ORIGIN') ?: '*';
$serverPort = getenv('PORT') ?: 9502;

$server = new Server('0.0.0.0', $serverPort);

$server->set(
    [
        'worker_num' => 1,
        'enable_coroutine' => true,
        'max_coroutine' => 100000,
        'output_buffer_size' => 128 * 1024,
    ],
);

$server->on('request', function (Request $request, Response $response) use ($publisher, $eventHistory, $config, $topicChannelManager, $corsOrigin) {
    $requestMethod = $request->server['request_method'];

    // CORS заголовки
    if ($corsOrigin) {
        $response->header('Access-Control-Allow-Origin', $corsOrigin);
        $response->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $response->header('Access-Control-Allow-Headers', 'Content-Type, Last-Event-ID');
        $response->header('Access-Control-Expose-Headers', 'Content-Type');

        // Обработка preflight запроса
        if ($requestMethod === 'OPTIONS') {
            $response->status(204);
            $response->end();
            return;
        }
    }

    $path = parse_url($request->server['request_uri'] ?? '/', PHP_URL_PATH);

    if ($path === '/health') {
        $response->status(200);
        $response->header('Content-Type', 'application/json');
        $response->end(json_encode(['status' => 'ok']));
        return;
    }

    if ($path !== '/sse') {
        $response->status(404);
        $response->header('Content-Type', 'text/plain; charset=utf-8');
        $response->end('Not Found');
        return;
    }

    $topic = $request->get['topic'] ?? 'default';

    if ($requestMethod === 'POST') {
        try {
            $event = $publisher->publish(
                $topic,
                $request->rawContent(),
                $request->get['id'] ?? null,
                $request->get['type'] ?? null,
            );

            foreach ($topicChannelManager->getByTopic($topic) as $channel) {
                if (!$channel->push($event, 0)) {
                    error_log('Failed to push event to channel: ' . $channel->errCode);

                    $channel->close();
                }
            }

            $response->end('Event published');
        } catch (Throwable $exception) {
            $response->status($exception->getCode() ?: 500);
            $response->end($exception->getMessage());
        }
        return;
    }

    if ($requestMethod === 'GET') {
        $response->header('Content-Type', 'text/event-stream');
        $response->header('Cache-Control', 'no-cache');
        $response->header('Connection', 'keep-alive');
        $response->header('X-Accel-Buffering', 'no');

        $lastEventId = $request->header['last-event-id'] ?? null;

        $response->write('retry: ' . ($config->retry * 1000) . "\n\n");

        go(function () use ($eventHistory, $response, $topic, $lastEventId, $config, $topicChannelManager) {
            $channel = $topicChannelManager->create($topic, $config->size);
            $output = new SwooleOutputAdapter($response);

            try {
                // Отправка событий из истории
                foreach ($eventHistory->getEvents($topic, $lastEventId) as $event) {
                    $output->write(EventMessageFormatter::format($event));
                }

                $lastMessageTime = time();

                // Ожидание новых событий из канала
                while (true) {
                    if (!$output->isWritable()) {
                        break;
                    }

                    $timeSinceLastMessage = time() - $lastMessageTime;
                    $timeUntilHeartbeat = max(0.1, $config->heartbeat - $timeSinceLastMessage);

                    $event = $channel->pop($timeUntilHeartbeat);

                    if ($event) {
                        $output->write(EventMessageFormatter::format($event));

                        $lastMessageTime = time();

                        continue;
                    }

                    if ($channel->errCode === SWOOLE_CHANNEL_CLOSED) {
                        break;
                    }

                    // Heartbeat
                    if ($timeSinceLastMessage >= $config->heartbeat) {
                        $output->write(":\n\n");

                        $lastMessageTime = time();
                    }
                }
            } catch (Throwable $exception) {
                error_log('SSE error: ' . $exception->getMessage());
            } finally {
                $topicChannelManager->delete($topic, $channel);

                if ($response->isWritable()) {
                    $response->end();
                }
            }
        });

        return;
    }

    $response->status(405);
    $response->header('Content-Type', 'text/plain; charset=utf-8');
    $response->end('Only GET or POST methods are allowed');
});

echo "Server started at http://127.0.0.1:$serverPort\n";
$server->start();
