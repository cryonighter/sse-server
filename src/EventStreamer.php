<?php

readonly class EventStreamer
{
    public function __construct(private string $topicsDir)
    {
    }

    public function stream(string $topic, ?string $lastEventId = null): void
    {
        $this->setup();

        echo "retry: 3000\n\n";
        flush();

        while (true) {
            if (connection_aborted()) {
                break;
            }

            // Heartbeat
            echo ":\n\n";
            flush();

            foreach ($this->getEvents($topic, $lastEventId) as $event) {
                echo "id: $event[id]\n";
                echo "data: $event[data]\n\n";
                flush();

                $lastEventId = $event['id'];
            }

            usleep(500000); // 0.5 seconds
        }
    }

    private function getEvents(string $topic, ?string $lastEventId): array
    {
        $events = [];

        $topicFile = $this->getTopicFile($topic);

        if (file_exists($topicFile)) {
            clearstatcache(true, $topicFile);

            $content = trim(file_get_contents($topicFile));

            foreach (explode("\n", $content) as $line) {
                if (empty($line)) {
                    continue;
                }

                $event = json_decode($line, true);

                $events[] = $event;

                if ($event['id'] === $lastEventId) {
                    $events = [];
                }
            }
        }

        return $events;
    }

    private function setup(): void
    {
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
    }

    private function getTopicFile(string $topic): string
    {
        return $this->topicsDir . '/' . sha1($topic) . '.txt';
    }
}
