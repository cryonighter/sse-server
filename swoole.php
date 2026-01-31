<?php

use ChannelManager\SwooleChannelManager;
use Factory\ConfigFactory;
use Factory\SwooleEventRecordDriverFactory;
use OutputAdapter\SwooleOutputAdapter;
use Swoole\Coroutine;
use Swoole\Http\Server;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Swoole\Table;

require 'autoload.php';

$config = new ConfigFactory()->create();
$eventRecordDriver = new SwooleEventRecordDriverFactory()->create($config);
$publisher = new EventPublisher($eventRecordDriver);
$eventHistory = new EventHistory($eventRecordDriver, $config);

$topicChannelManager = new SwooleChannelManager();

$eventTable = new Table(10240);
$eventTable->column('topic', Table::TYPE_STRING, 255);
$eventTable->column('data', Table::TYPE_STRING, 65535);
$eventTable->column('worker_id', Table::TYPE_INT);
$eventTable->column('timestamp', Table::TYPE_FLOAT);
$eventTable->create();

$corsOrigin = getenv(Env::CORS_ORIGIN) ?: '*';
$serverPort = getenv('PORT') ?: 9502;
$workerNum = getenv('WORKER_NUM') ?: swoole_cpu_num();

$server = new Server('0.0.0.0', $serverPort);

$server->set(
    [
        'worker_num' => $workerNum,
        'enable_coroutine' => true,
        'max_coroutine' => 100000,
        'output_buffer_size' => 128 * 1024,
    ],
);

$server->on('workerStart', function (Server $server, int $workerId) use ($eventTable, $config, $topicChannelManager) {
    echo "Worker #$workerId started\n";

    go(function () use ($eventTable, $workerId, $config, $topicChannelManager) {
        $processedEvents = [];
        $cleanupCounter = 0;

        while (true) {
            Coroutine::sleep(0.01);

            foreach ($eventTable as $key => $row) {
                if ($row['worker_id'] === $workerId || isset($processedEvents[$key])) {
                    continue;
                }

                $event = unserialize($row['data']);

                if ($event === false) {
                    continue;
                }

                $topicChannelManager->pushToTopic($row['topic'], $event);

                $processedEvents[$key] = microtime(true);
            }

            $cleanupCounter++;

            if ($cleanupCounter >= 100) {
                $now = microtime(true);

                foreach ($eventTable as $key => $row) {
                    if ($now - $row['timestamp'] > 5) {
                        $eventTable->del($key);
                    }
                }

                foreach ($processedEvents as $key => $timestamp) {
                    if ($now - $timestamp > 5) {
                        unset($processedEvents[$key]);
                    }
                }

                $cleanupCounter = 0;
            }
        }
    });
});

$server->on('request', function (Request $request, Response $response) use ($publisher, $eventHistory, $config, $topicChannelManager, $eventTable, $server, $corsOrigin) {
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

            $topicChannelManager->pushToTopic($topic, $event);

            if ($server->setting['worker_num'] > 1) {
                $workerId = $server->getWorkerId();

                $eventTable->set(uniqid("{$workerId}_", true), [
                    'topic' => $topic,
                    'data' => serialize($event),
                    'worker_id' => $workerId,
                    'timestamp' => microtime(true),
                ]);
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

echo "Server started at http://127.0.0.1:$serverPort with $workerNum workers\n";
$server->start();
